<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Servicio de logging centralizado para el sistema de chat.
 *
 * Proporciona métodos estructurados para registrar:
 *  - Conexiones y desconexiones de plataformas
 *  - Mensajes entrantes (con metadatos de plataforma y usuario)
 *  - Errores concretos con contexto
 *  - Eventos del modo de prueba (simulación)
 *
 * Todos los logs se escriben en el canal 'chat' (logs/chat.log),
 * definido en config/logging.php, además del canal por defecto de Laravel.
 */
class ChatLoggerService
{
    // ── Conexión ──────────────────────────────────────────────────────────────

    public function connected(string $platform, string $channel, int $userId): void
    {
        $this->log('info', 'CONNECTED', $platform, [
            'channel' => $channel,
            'user_id' => $userId,
        ]);
    }

    public function disconnected(string $platform, string $channel, ?string $reason = null): void
    {
        $this->log('warning', 'DISCONNECTED', $platform, [
            'channel' => $channel,
            'reason' => $reason ?? 'unknown',
        ]);
    }

    public function reconnecting(string $platform, string $channel, int $attempt): void
    {
        $this->log('info', 'RECONNECTING', $platform, [
            'channel' => $channel,
            'attempt' => $attempt,
        ]);
    }

    public function connectionFailed(string $platform, string $channel, string $error): void
    {
        $this->log('error', 'CONNECTION_FAILED', $platform, [
            'channel' => $channel,
            'error' => $error,
        ]);
    }

    // ── Mensajes ──────────────────────────────────────────────────────────────

    public function messageReceived(string $platform, string $channel, string $chatter, string $message): void
    {
        $this->log('debug', 'MESSAGE_RECEIVED', $platform, [
            'channel' => $channel,
            'chatter' => $chatter,
            'message' => mb_substr($message, 0, 200), // truncar para no llenar logs
            'length' => mb_strlen($message),
        ]);
    }

    public function messageDispatched(string $platform, string $chatter, string $message, int $userId): void
    {
        $this->log('info', 'MESSAGE_DISPATCHED', $platform, [
            'user_id' => $userId,
            'chatter' => $chatter,
            'message' => mb_substr($message, 0, 200),
        ]);
    }

    public function messageFiltered(string $platform, string $chatter, string $reason): void
    {
        $this->log('debug', 'MESSAGE_FILTERED', $platform, [
            'chatter' => $chatter,
            'reason' => $reason,
        ]);
    }

    public function messageGuarded(string $platform, string $chatter, string $message, string $reason): void
    {
        $this->log('info', 'MESSAGE_GUARDED', $platform, [
            'chatter' => $chatter,
            'message' => mb_substr($message, 0, 100),
            'reason' => $reason,
        ]);
    }

    public function ttsSkipped(string $platform, string $chatter, string $message): void
    {
        $this->log('info', 'TTS_SKIPPED', $platform, [
            'chatter' => $chatter,
            'message' => mb_substr($message, 0, 200),
            'reason' => 'test_mode=true — no real API call made',
        ]);
    }

    // ── Errores ───────────────────────────────────────────────────────────────

    public function error(string $platform, string $context, string $error, array $extra = []): void
    {
        $this->log('error', "ERROR:{$context}", $platform, array_merge(['error' => $error], $extra));
    }

    // ── Modo Test / Simulación ────────────────────────────────────────────────

    public function settingsLoaded(int $userId, string $source, array $settings): void
    {
        $this->log('debug', 'SETTINGS_LOADED', 'system', [
            'user_id' => $userId,
            'source' => $source,   // 'db' | 'fallback'
            'tts_enabled' => $settings['tts_enabled'] ?? true,
            'max_message_length' => $settings['max_message_length'] ?? null,
            'user_cooldown_seconds' => $settings['user_cooldown_seconds'] ?? null,
            'global_rate_limit' => $settings['global_rate_limit'] ?? null,
        ]);
    }

    public function simulatedMessage(string $platform, string $chatter, string $message): void
    {
        $this->log('info', 'SIMULATED_MESSAGE', $platform, [
            'chatter' => $chatter,
            'message' => $message,
            'test_mode' => true,
        ]);
    }

    public function testModeActive(): void
    {
        Log::channel('chat')->info('[TEST_MODE] El sistema está en modo de prueba. No se realizarán llamadas a APIs externas.');
        Log::info('[ChatLogger] TEST_MODE activo.');
    }

    // ── Interno ───────────────────────────────────────────────────────────────

    private function log(string $level, string $event, string $platform, array $context = []): void
    {
        $payload = array_merge(['platform' => strtoupper($platform), 'event' => $event], $context);

        // Escribe en el canal 'chat' (logs/chat.log)
        try {
            Log::channel('chat')->{$level}("[{$platform}:{$event}]", $payload);
        } catch (\Throwable $e) {
            // Fallback: si el canal 'chat' falla, el mensaje va al log por defecto
            Log::warning("[ChatLogger] Canal 'chat' no disponible: " . $e->getMessage());
        }

        // También escribe en el canal por defecto (laravel.log) para doble cobertura
        Log::$level("[Chat:{$platform}:{$event}]", $payload);
    }
}
