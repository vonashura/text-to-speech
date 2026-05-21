<?php

namespace App\Jobs;

use App\Events\TtsReady;
use App\Models\TtsMessage;
use App\Models\User;
use App\Services\ChatLoggerService;
use App\Services\StreamSettingsService;
use App\Services\TextToSpeechService;
use App\Services\ProfanityFilterService;
use App\Services\TtsGuardService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job que orquesta el flujo completo de Chat → TTS → WebSocket.
 *
 * Este job es procesado por Laravel Horizon en la cola 'tts'.
 *
 * Flujo (en orden de ejecución):
 * 1.  Bot activo?
 * 2.  ¿Empieza con '!'?           → filtrar comando
 * 3.  ¿Contiene profanidad?        → filtrar
 * 4.  ¿Límite diario alcanzado?    → rechazar
 * 5.  TtsGuard (longitud, cooldown, duplicado, rate limit) → rechazar
 * 6.  Síntesis TTS (real o simulada en test mode)
 * 7.  Guardar en BD + actualizar contador
 * 8.  Broadcast TtsReady → overlay OBS
 */
class ProcessChatMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(
        public readonly int $userId,
        public readonly string $chatterUsername,
        public readonly string $message,
        public readonly string $platform,          // 'twitch' | 'tiktok'
        public readonly string $role = 'viewer',   // Twitch: broadcaster|mod|vip|sub|viewer. TikTok: 'viewer'
    ) {
    }

    public function handle(
        TextToSpeechService $ttsService,
        ProfanityFilterService $profanityFilter,
        ChatLoggerService $logger,
        TtsGuardService $guard,
        StreamSettingsService $settingsService,
    ): void {
        $user = User::with('streamSettings')->findOrFail($this->userId);
        $settings = $user->streamSettings;

        // ── 0. Cargar configuración dinámica (BD → config fallback) ────────────────────────
        $guardSettings = $settingsService->getGuardSettings($this->userId, $logger);

        // ── 1. Verificar que el bot esté activo ──────────────────────────────
        if (!$settings?->is_active) {
            Log::debug("[ProcessChatMessage] Bot inactivo para user #{$this->userId}. Mensaje descartado.");
            return;
        }

        // ── 2. Filtrar comandos (mensajes que empiezan con '!') ───────────────
        if (str_starts_with(ltrim($this->message), '!')) {
            $logger->messageFiltered($this->platform, $this->chatterUsername, 'command');
            $this->logFiltered('command');
            return;
        }

        // ── 3. Filtrar profanidades ───────────────────────────────────────────
        if ($profanityFilter->contains($this->message)) {
            $logger->messageFiltered($this->platform, $this->chatterUsername, 'profanity');
            $this->logFiltered('profanity');
            return;
        }

        // ── 4. Comprobar límite diario del plan Free ──────────────────────────
        if ($user->hasReachedDailyLimit()) {
            $logger->error($this->platform, 'DAILY_LIMIT', "Límite diario alcanzado para user #{$this->userId}");
            return;
        }

        // ── 5. TtsGuard: longitud, cooldown, duplicado, rate limit, rol ──────────────
        $guardReason = $guard->check($this->userId, $this->chatterUsername, $this->message, $this->role, $guardSettings);

        if ($guardReason !== null) {
            $logger->messageGuarded($this->platform, $this->chatterUsername, $this->message, $guardReason);
            $this->logFiltered("guard:{$guardReason}");
            return;
        }

        // ── 6. Construir el texto a leer ──────────────────────────────────────
        $textToSpeak = "{$this->chatterUsername} dice: {$this->message}";

        // ── 7. Síntesis TTS (o modo test) ─────────────────────────────────────
        if (config('app.test_mode', false)) {
            $audioBase64 = base64_encode('[TEST_MODE: audio simulado para ' . $textToSpeak . ']');
            $logger->ttsSkipped($this->platform, $this->chatterUsername, $this->message);
        } else {
            $audioBase64 = $ttsService->synthesize(
                text: $textToSpeak,
                voice: $settings->tts_voice,
                speed: $settings->tts_speed,
            );

            if (!$audioBase64) {
                $logger->error($this->platform, 'TTS_SYNTHESIS', "Síntesis fallida para user #{$this->userId}", [
                    'chatter' => $this->chatterUsername,
                ]);
                return;
            }
        }

        // ── 8. Guardar registro en BD y actualizar contador ───────────────────
        TtsMessage::create([
            'user_id' => $this->userId,
            'platform' => $this->platform,
            'chatter_username' => $this->chatterUsername,
            'message' => $this->message,
            'status' => 'processed',
            'processed_at' => now(),
        ]);

        $settings->increment('daily_message_count');
        $settings->update(['last_message_date' => now()->toDateString()]);

        // ── 9. Broadcast al overlay de OBS vía Reverb ─────────────────────────
        broadcast(new TtsReady(
            overlayToken: $settings->overlay_token,
            username: $this->chatterUsername,
            message: $this->message,
            audioBase64: $audioBase64,
            platform: $this->platform,
        ));

        $logger->messageDispatched($this->platform, $this->chatterUsername, $this->message, $this->userId);
    }

    private function logFiltered(string $reason): void
    {
        TtsMessage::create([
            'user_id' => $this->userId,
            'platform' => $this->platform,
            'chatter_username' => $this->chatterUsername,
            'message' => $this->message,
            'status' => 'filtered',
            'processed_at' => now(),
        ]);
    }
}
