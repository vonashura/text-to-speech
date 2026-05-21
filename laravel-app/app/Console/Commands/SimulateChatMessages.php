<?php

namespace App\Console\Commands;

use App\Jobs\ProcessChatMessage;
use App\Models\User;
use App\Services\ChatLoggerService;
use Illuminate\Console\Command;

/**
 * Comando Artisan para simular mensajes de chat sin necesitar conexión real.
 *
 * Permite inyectar mensajes ficticios de Twitch o TikTok directamente
 * en la cola de procesamiento, validando toda la cadena interna:
 *   ProcessChatMessage → ProfanityFilter → TtsService → TtsReady event
 *
 * Uso básico:
 *   php artisan chat:simulate {userId}
 *
 * Opciones:
 *   --platform=twitch|tiktok     Plataforma a simular (default: twitch)
 *   --count=5                    Número de mensajes a enviar (default: 5)
 *   --delay=1                    Segundos entre mensajes (default: 1)
 *   --chatter=NombreUsuario      Nombre del chatter simulado (default: aleatorio)
 *   --message="Texto"            Mensaje fijo (default: aleatorio de la lista)
 *   --test-mode                  No llama a la API TTS real (solo loga el flujo)
 */
class SimulateChatMessages extends Command
{
    protected $signature = 'chat:simulate
                            {userId : ID del usuario en nuestra BD}
                            {--platform=twitch : Plataforma a simular (twitch|tiktok)}
                            {--count=5 : Número de mensajes a enviar}
                            {--delay=1 : Segundos entre mensajes}
                            {--chatter= : Nombre del chatter (vacío = aleatorio)}
                            {--message= : Mensaje fijo (vacío = aleatorio)}
                            {--role=viewer : Rol del chatter (broadcaster|mod|vip|sub|viewer)}
                            {--test-mode : Activa el modo test (sin TTS real)}';

    protected $description = 'Simula mensajes de chat para validar el pipeline interno sin conexión real';

    /** Mensajes de prueba con variedad de escenarios */
    private array $sampleMessages = [
        'Hola a todos desde el chat!',
        'Qué buena la música de fondo!',
        'Cuando empieza la partida?',
        '!comando esto debe filtrarse',
        'Me encanta este streamer',
        'GG WP todos',
        'Primera vez aquí, parece guay',
        'Alguien sabe cómo funciona el TTS?',
        'Probando el bot de texto a voz',
        'Muy buena jugada!',
    ];

    private array $sampleChatters = [
        'GamerPro99',
        'StreamFan2024',
        'ChatMaster',
        'TwitchViewer',
        'DonadorActivo',
        'NuevoSeguidor',
        'FanDelStream',
        'SpectadorX',
    ];

    public function handle(ChatLoggerService $logger): int
    {
        $userId = (int) $this->argument('userId');
        $platform = $this->option('platform');
        $count = (int) $this->option('count');
        $delaySeconds = (int) $this->option('delay');
        $role = $this->option('role') ?: 'viewer';
        $testMode = $this->option('test-mode') || config('app.test_mode', false);

        // ── Validaciones ──────────────────────────────────────────────────────
        $user = User::with('streamSettings')->find($userId);

        if (!$user) {
            $this->error("Usuario #{$userId} no encontrado.");
            return self::FAILURE;
        }

        if (!in_array($platform, ['twitch', 'tiktok'], true)) {
            $this->error("Plataforma inválida. Usa: twitch | tiktok");
            return self::FAILURE;
        }

        if ($count < 1 || $count > 100) {
            $this->error("El número de mensajes debe estar entre 1 y 100.");
            return self::FAILURE;
        }

        // ── Cabecera informativa ──────────────────────────────────────────────
        $this->newLine();
        $this->line('  <fg=cyan;options=bold>TTS Live — Simulador de Chat</>');
        $this->line('  ─────────────────────────────────────────────────');
        $this->line("  Usuario  : <fg=yellow>#{$userId} — {$user->name}</>");
        $this->line("  Plataforma: <fg=magenta>" . strtoupper($platform) . "</>");
        $this->line("  Mensajes : <fg=yellow>{$count}</>");
        $this->line("  Rol      : <fg=cyan>{$role}</>");
        $this->line("  Delay    : <fg=yellow>{$delaySeconds}s</>");
        $this->line("  Modo Test: <fg=" . ($testMode ? 'green' : 'red') . ">" . ($testMode ? 'ACTIVO (sin TTS real)' : 'DESACTIVADO (TTS real)') . "</>");
        $this->newLine();

        if ($testMode) {
            $logger->testModeActive();
            $this->warn('  [TEST MODE] Los jobs se despacharán pero el TTS no llamará a la API real.');
        }

        // ── Enviar mensajes simulados ─────────────────────────────────────────
        for ($i = 1; $i <= $count; $i++) {
            $chatter = $this->option('chatter') ?: $this->randomChatter();
            $message = $this->option('message') ?: $this->randomMessage();

            $this->line("  [{$i}/{$count}] <fg=cyan>{$platform}</> | <fg=yellow>{$chatter}</>: {$message}");

            $logger->simulatedMessage($platform, $chatter, $message);

            ProcessChatMessage::dispatch(
                userId: $userId,
                chatterUsername: $chatter,
                message: $message,
                platform: $platform,
                role: $role,
            )->onQueue('tts');

            if ($i < $count && $delaySeconds > 0) {
                sleep($delaySeconds);
            }
        }

        $this->newLine();
        $this->info("  ✔ {$count} mensajes despachados a la cola 'tts'.");
        $this->line('  Ejecuta el worker para procesarlos:');
        $this->line('  <fg=cyan>php artisan queue:work --queue=tts,default</>');
        $this->newLine();

        return self::SUCCESS;
    }

    private function randomChatter(): string
    {
        return $this->sampleChatters[array_rand($this->sampleChatters)] . rand(1, 999);
    }

    private function randomMessage(): string
    {
        return $this->sampleMessages[array_rand($this->sampleMessages)];
    }
}
