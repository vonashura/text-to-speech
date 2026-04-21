<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Servicio de integración con Google Cloud Text-to-Speech API.
 *
 * Configuración requerida en .env:
 *   GOOGLE_TTS_API_KEY=tu_api_key
 *
 * La API devuelve el audio como Base64 MP3, que se envía
 * directamente al overlay de OBS mediante el evento TtsReady.
 *
 * Documentación: https://cloud.google.com/text-to-speech/docs/reference/rest
 */
class TextToSpeechService
{
    private const API_URL = 'https://texttospeech.googleapis.com/v1/text:synthesize';

    // Mapeo de velocidades amigables a tasas SSML
    private const SPEED_MAP = [
        'slow' => 0.75,
        'normal' => 1.00,
        'fast' => 1.25,
    ];

    public function synthesize(
        string $text,
        string $voice = 'es-ES-Standard-A',
        string $speed = 'normal',
    ): ?string {
        $apiKey = config('services.google_tts.api_key');

        $speakingRate = self::SPEED_MAP[$speed] ?? 1.00;

        try {
            $response = Http::withOptions(['timeout' => 15])
                ->post(self::API_URL . "?key={$apiKey}", [
                    'input' => [
                        'text' => $text,
                    ],
                    'voice' => [
                        'languageCode' => 'es-ES',
                        'name' => $voice,
                    ],
                    'audioConfig' => [
                        'audioEncoding' => 'MP3',
                        'speakingRate' => $speakingRate,
                        // Volumen gestionado en el cliente (overlay JS)
                    ],
                ]);

            if ($response->successful()) {
                // La API devuelve el campo 'audioContent' en Base64
                return $response->json('audioContent');
            }

            Log::error('Google TTS API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;

        } catch (\Throwable $e) {
            Log::error('Google TTS exception: ' . $e->getMessage());
            return null;
        }
    }
}
