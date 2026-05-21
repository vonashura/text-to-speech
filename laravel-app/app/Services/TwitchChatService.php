<?php

namespace App\Services;

use App\Jobs\ProcessChatMessage;
use Illuminate\Support\Facades\Log;

/**
 * Servicio de escucha del chat de Twitch (IRC sobre TCP).
 *
 * Conecta al chat de Twitch usando el protocolo TMI (Twitch Messaging Interface).
 * Este servicio es invocado por el comando `chat:listen {userId}` y corre
 * como proceso de larga duración.
 *
 * Configuración requerida en .env:
 *   TWITCH_BOT_OAUTH_TOKEN=oauth:tu_token_de_bot
 *   TWITCH_BOT_USERNAME=nombre_de_tu_bot
 *
 * Modo Test (TEST_MODE=true en .env):
 *   No conecta al servidor Twitch. Solo loguea que estaría conectando.
 *
 * Uso desde el comando Artisan:
 *   php artisan chat:listen {userId}
 */
class TwitchChatService
{
    private const IRC_HOST = 'irc.chat.twitch.tv';
    private const IRC_PORT = 6667;
    private const CONNECT_TIMEOUT = 30;
    private const MAX_RECONNECT_ATTEMPTS = 5;
    private const RECONNECT_DELAY_SECONDS = 5;

    public function __construct(private readonly ChatLoggerService $logger)
    {
    }

    /**
     * Escucha el chat de Twitch en tiempo real (proceso bloqueante).
     *
     * @param string $channel  Canal de Twitch (sin '#')
     * @param int    $userId   ID del usuario en nuestra BD
     */
    public function listenToChannel(string $channel, int $userId): void
    {
        // ── Modo Test ─────────────────────────────────────────────────────────
        if (config('app.test_mode', false)) {
            $this->logger->testModeActive();
            Log::info("[TwitchChatService] TEST_MODE: simularía conexión a #{$channel} para user #{$userId}.");
            return;
        }

        $botOAuth = config('services.twitch.bot_oauth_token');
        $botUsername = config('services.twitch.bot_username');

        if (empty($botOAuth) || empty($botUsername)) {
            $this->logger->connectionFailed('twitch', $channel, 'TWITCH_BOT_OAUTH_TOKEN o TWITCH_BOT_USERNAME no configurados en .env');
            return;
        }

        $attempt = 0;

        while ($attempt < self::MAX_RECONNECT_ATTEMPTS) {
            $attempt++;

            if ($attempt > 1) {
                $this->logger->reconnecting('twitch', $channel, $attempt);
                sleep(self::RECONNECT_DELAY_SECONDS);
            }

            $connection = $this->connect($channel);

            if (!$connection) {
                continue; // el error ya fue logueado dentro de connect()
            }

            $this->logger->connected('twitch', $channel, $userId);
            $attempt = 0; // reset al conectar con éxito

            // Autenticación IRC
            fwrite($connection, "PASS {$botOAuth}\r\n");
            fwrite($connection, "NICK {$botUsername}\r\n");
            // Solicitar tags de Twitch (badges, display-name, etc.)
            fwrite($connection, "CAP REQ :twitch.tv/tags twitch.tv/commands\r\n");
            fwrite($connection, "JOIN #{$channel}\r\n");

            // ── Bucle de escucha ──────────────────────────────────────────
            while (!feof($connection)) {
                $raw = fgets($connection, 1024);

                if ($raw === false) {
                    break; // conexión perdida
                }

                if (!$raw) {
                    continue;
                }

                $raw = trim($raw);

                // PING → PONG (mantiene la conexión viva)
                if (str_starts_with($raw, 'PING')) {
                    fwrite($connection, "PONG :tmi.twitch.tv\r\n");
                    Log::debug("[Twitch] PING respondido.");
                    continue;
                }

                // Detectar PRIVMSG (mensajes de chat reales)
                // Formato sin tags : :username!u@u.tmi.twitch.tv PRIVMSG #canal :mensaje
                // Formato con tags : @tag1=val1;tag2=val2 :username!u@u.tmi.twitch.tv PRIVMSG #canal :mensaje
                $tags = [];
                $line = $raw;

                if (str_starts_with($raw, '@')) {
                    [$tagStr, $line] = explode(' ', $raw, 2);
                    // Parsear tags: key=value;key2=value2
                    foreach (explode(';', ltrim($tagStr, '@')) as $pair) {
                        [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
                        $tags[$k] = $v;
                    }
                }

                if (preg_match('/:(\w+)!\w+@\w+\.tmi\.twitch\.tv PRIVMSG #\w+ :(.+)$/i', $line, $matches)) {
                    $chatter = $matches[1];
                    $message = $matches[2];
                    $role = $this->resolveTwitchRole($tags);

                    $this->logger->messageReceived('twitch', $channel, $chatter, $message);

                    ProcessChatMessage::dispatch(
                        userId: $userId,
                        chatterUsername: $chatter,
                        message: $message,
                        platform: 'twitch',
                        role: $role,
                    )->onQueue('tts');

                    $this->logger->messageDispatched('twitch', $chatter, $message, $userId);
                }
            }

            fclose($connection);
            $this->logger->disconnected('twitch', $channel, 'EOF o pérdida de conexión');
        }

        $this->logger->error('twitch', 'MAX_RECONNECT', "Se agotaron los {$attempt} intentos de reconexión al canal #{$channel}.");
    }

    /**
     * Abre la conexión TCP al servidor IRC de Twitch.
     * Devuelve el recurso de socket o false si falla.
     *
     * @return resource|false
     */
    private function connect(string $channel): mixed
    {
        $connection = @fsockopen(self::IRC_HOST, self::IRC_PORT, $errno, $errstr, self::CONNECT_TIMEOUT);

        if (!$connection) {
            $this->logger->connectionFailed('twitch', $channel, "fsockopen error [{$errno}]: {$errstr}");
            return false;
        }

        // Configura socket como no-bloqueante con timeout de lectura de 300s
        stream_set_timeout($connection, 300);

        return $connection;
    }

    /**
     * Resuelve el rol interno de un chatter a partir de los badges de IRC.
     *
     * Badge examples: "broadcaster/1", "moderator/1", "vip/1", "subscriber/12"
     * Si no hay badges → 'viewer'
     *
     * Prioridad (de mayor a menor): broadcaster > mod > vip > sub > viewer
     *
     * @param array<string,string> $tags IRC tag key-value pairs
     */
    private function resolveTwitchRole(array $tags): string
    {
        $badges = $tags['badges'] ?? '';

        if (empty($badges)) {
            return 'viewer';
        }

        // Extraer sólo los nombres de los badges (ignorar el número de versión)
        $badgeNames = array_map(
            fn(string $b) => explode('/', $b)[0],
            explode(',', $badges)
        );

        // Prioridad estricta: el rol más alto que tenga gana
        return match (true) {
            in_array('broadcaster', $badgeNames) => 'broadcaster',
            in_array('moderator', $badgeNames) => 'mod',
            in_array('vip', $badgeNames) => 'vip',
            in_array('subscriber', $badgeNames) => 'sub',
            default => 'viewer',
        };
    }
}
