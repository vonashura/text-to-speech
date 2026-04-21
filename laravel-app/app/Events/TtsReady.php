<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Evento difundido al overlay de OBS vía WebSocket (Laravel Reverb).
 *
 * Flujo completo del TTS:
 * 1. Chat Worker (Twitch/TikTok) → recibe mensaje
 * 2. ProcessChatMessage Job → filtra, llama a TTS API
 * 3. TtsReady Event → broadcast al canal del overlay
 * 4. OBS Overlay JS → escucha el evento y reproduce el audio
 */
class TtsReady implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $overlayToken,  // Token único del streamer
        public readonly string $username,      // "[Username] dice:"
        public readonly string $message,       // Texto del mensaje
        public readonly string $audioBase64,   // Audio MP3 en Base64 desde la API TTS
        public readonly string $platform,      // 'twitch' | 'tiktok'
    ) {
    }

    /**
     * Canal privado identificado por el overlay token del streamer.
     * La página del overlay se suscribe a este canal.
     */
    public function broadcastOn(): Channel
    {
        return new Channel("overlay.{$this->overlayToken}");
    }

    public function broadcastAs(): string
    {
        return 'tts.ready';
    }

    public function broadcastWith(): array
    {
        return [
            'username' => $this->username,
            'message' => $this->message,
            'audio' => $this->audioBase64,
            'platform' => $this->platform,
        ];
    }
}
