<?php

namespace App\Services;

use App\Jobs\ProcessChatMessage;
use App\Models\StreamSettings;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

/**
 * Servicio de escucha del chat de Twitch (IRC sobre WebSocket).
 *
 * Conecta al chat de Twitch usando el protocolo TMI (Twitch Messaging Interface)
 * en un proceso de larga duración gestionado por Laravel Horizon.
 *
 * Configuración requerida en .env:
 *   TWITCH_CLIENT_ID=...
 *   TWITCH_CLIENT_SECRET=...
 *   TWITCH_BOT_OAUTH_TOKEN=oauth:tu_token_de_bot
 *   TWITCH_BOT_USERNAME=nombre_de_tu_bot
 *
 * Uso desde un Artisan Command (chat:listen):
 *   $service->listenToChannel('canal_twitch', $userId);
 */
class TwitchChatService
{
    /**
     * Escucha el chat de Twitch en tiempo real.
     * Se conecta vía WebSocket IRC al servidor de Twitch.
     *
     * @param string $channel  Canal de Twitch (sin '#')
     * @param int    $userId   ID del usuario en nuestra BD
     */
    public function listenToChannel(string $channel, int $userId): void
    {
        $botOAuth = config('services.twitch.bot_oauth_token');
        $botUsername = config('services.twitch.bot_username');

        $connection = fsockopen('irc.chat.twitch.tv', 6667, $errno, $errstr, 30);

        if (!$connection) {
            Log::error("Twitch IRC: No se pudo conectar - {$errstr}");
            return;
        }

        // Autenticación con el servidor IRC de Twitch
        fwrite($connection, "PASS {$botOAuth}\r\n");
        fwrite($connection, "NICK {$botUsername}\r\n");
        fwrite($connection, "JOIN #{$channel}\r\n");

        Log::info("Twitch IRC: Conectado al canal #{$channel}");

        // Bucle de escucha continua
        while (!feof($connection)) {
            $raw = fgets($connection, 1024);

            if (!$raw) {
                continue;
            }

            // Responder a PING para mantener la conexión viva
            if (str_starts_with($raw, 'PING')) {
                fwrite($connection, "PONG :tmi.twitch.tv\r\n");
                continue;
            }

            // Parsear mensajes PRIVMSG (mensajes de chat)
            // Formato: :username!username@username.tmi.twitch.tv PRIVMSG #canal :mensaje
            if (preg_match('/^:(\w+)!\w+@\w+\.tmi\.twitch\.tv PRIVMSG #\w+ :(.+)$/i', trim($raw), $matches)) {
                $chatterUsername = $matches[1];
                $messageText = $matches[2];

                // Despachar el job de procesamiento TTS a la cola de Horizon
                ProcessChatMessage::dispatch(
                    userId: $userId,
                    chatterUsername: $chatterUsername,
                    message: $messageText,
                    platform: 'twitch',
                )->onQueue('tts');
            }
        }

        fclose($connection);
        Log::warning("Twitch IRC: Conexión cerrada para #{$channel}");
    }
}
