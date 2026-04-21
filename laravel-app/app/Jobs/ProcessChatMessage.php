<?php

namespace App\Jobs;

use App\Events\TtsReady;
use App\Models\StreamSettings;
use App\Models\TtsMessage;
use App\Models\User;
use App\Services\TextToSpeechService;
use App\Services\ProfanityFilterService;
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
 * Flujo:
 * 1. Recibe el mensaje en bruto del chat.
 * 2. Filtra profanidades y comandos (mensajes que empiezan con '!').
 * 3. Verifica el límite diario del plan Free.
 * 4. Llama a TextToSpeechService (Google Cloud TTS) → obtiene MP3 Base64.
 * 5. Registra el mensaje en la base de datos.
 * 6. Dispara el evento TtsReady para retransmitir al overlay vía Reverb.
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
    ) {
    }

    public function handle(
        TextToSpeechService $ttsService,
        ProfanityFilterService $profanityFilter,
    ): void {
        $user = User::with('streamSettings')->findOrFail($this->userId);
        $settings = $user->streamSettings;

        // ── 1. Verificar que el bot esté activo ──────────────────────
        if (!$settings?->is_active) {
            return;
        }

        // ── 2. Filtrar comandos (mensajes que empiezan con '!') ───────
        if (str_starts_with(ltrim($this->message), '!')) {
            $this->logFiltered('command');
            return;
        }

        // ── 3. Filtrar profanidades ───────────────────────────────────
        if ($profanityFilter->contains($this->message)) {
            $this->logFiltered('profanity');
            return;
        }

        // ── 4. Comprobar límite diario del plan Free ──────────────────
        if ($user->hasReachedDailyLimit()) {
            Log::warning("TTS: Límite diario alcanzado para user #{$this->userId}");
            return;
        }

        // ── 5. Construir el texto a leer ──────────────────────────────
        // Formato: "[Username] dice: [Mensaje]"
        $textToSpeak = "{$this->chatterUsername} dice: {$this->message}";

        // ── 6. Llamar a la API de Google Cloud TTS ────────────────────
        $audioBase64 = $ttsService->synthesize(
            text: $textToSpeak,
            voice: $settings->tts_voice,
            speed: $settings->tts_speed,
        );

        if (!$audioBase64) {
            Log::error("TTS: Síntesis fallida para user #{$this->userId}");
            return;
        }

        // ── 7. Guardar registro en BD y actualizar contador ───────────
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

        // ── 8. Broadcast al overlay de OBS vía Reverb ─────────────────
        broadcast(new TtsReady(
            overlayToken: $settings->overlay_token,
            username: $this->chatterUsername,
            message: $this->message,
            audioBase64: $audioBase64,
            platform: $this->platform,
        ));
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
