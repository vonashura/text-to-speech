<?php

namespace App\Services;

use App\Jobs\ProcessChatMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Servicio de escucha del chat en vivo de TikTok.
 *
 * ═══════════════════════════════════════════════════════════════════════
 * EVALUACIÓN DEL ENFOQUE ACTUAL (username-based, librería no oficial)
 * ═══════════════════════════════════════════════════════════════════════
 *
 * TikTok NO dispone de una API pública oficial para leer el chat en vivo
 * a fecha de 2026. Todos los métodos disponibles son NO OFICIALES:
 *
 *  OPCIÓN A — Proxy Python (tiktoklive / TikTok-Live-Connector) [RECOMENDADO]
 *    - Librería Node/Python que conecta a los WebSockets internos de TikTok.
 *    - Se identifica por el uniqueId (username) del streamer → VÁLIDO.
 *    - Limitaciones: TikTok puede romper la integración en cualquier update.
 *    - Arquitectura: Worker Python expuesto como endpoint interno que este
 *      servicio consume via HTTP (con TIKTOK_INTERNAL_SECRET).
 *
 *  OPCIÓN B — Polling de endpoint no oficial [DÉBIL]
 *    - Llama a endpoints internos del site sin autenticación real.
 *    - Alta tasa de bloqueo. No recomendado para producción.
 *
 *  OPCIÓN C — API oficial de TikTok for Developers [FUTURO]
 *    - Requiere aprobación del programa "TikTok for Developers Live".
 *    - No disponible públicamente por ahora.
 *
 * CONCLUSIÓN:
 *   El enfoque actual (username → proxy Python) está bien orientado.
 *   Es la práctica estándar en la industria para bots de TikTok Live.
 *   Su mayor limitación es la fragilidad ante actualizaciones de TikTok,
 *   pero es aceptable mientras no exista API oficial.
 *
 * ═══════════════════════════════════════════════════════════════════════
 *
 * Configuración requerida en .env:
 *   TIKTOK_INTERNAL_SECRET=your_shared_secret
 *   TIKTOK_WORKER_URL=http://localhost:9000   ← URL del worker Python
 *
 * El worker Python debe exponer un endpoint:
 *   GET /messages?username={uniqueId}&since={timestamp}
 *   Respuesta: { "messages": [{ "user": "...", "text": "..." }] }
 */
class TikTokChatService
{
    private const POLL_INTERVAL_SECONDS = 3;
    private const MAX_ERRORS_BEFORE_STOP = 10;

    public function __construct(private readonly ChatLoggerService $logger)
    {
    }

    /**
     * Escucha el chat de TikTok Live vía polling al worker Python.
     * Proceso bloqueante (loop continuo).
     *
     * @param string $tiktokUniqueId  Username de TikTok del streamer
     * @param int    $userId          ID del usuario en nuestra BD
     */
    public function listenToChannel(string $tiktokUniqueId, int $userId): void
    {
        // ── Modo Test ─────────────────────────────────────────────────────────
        if (config('app.test_mode', false)) {
            $this->logger->testModeActive();
            Log::info("[TikTokChatService] TEST_MODE: simularía conexión a @{$tiktokUniqueId} para user #{$userId}.");
            return;
        }

        $workerUrl = config('services.tiktok.worker_url');
        $secret = config('services.tiktok.internal_secret');

        if (empty($workerUrl)) {
            $this->logger->connectionFailed('tiktok', $tiktokUniqueId, 'TIKTOK_WORKER_URL no configurado en .env. El worker Python no está disponible.');
            return;
        }

        $this->logger->connected('tiktok', $tiktokUniqueId, $userId);

        $errorCount = 0;
        $since = now()->timestamp;

        while (true) {
            try {
                $response = Http::withHeaders(['X-Internal-Secret' => $secret])
                    ->timeout(10)
                    ->get("{$workerUrl}/messages", [
                        'username' => $tiktokUniqueId,
                        'since' => $since,
                    ]);

                if (!$response->successful()) {
                    $errorCount++;
                    $this->logger->error('tiktok', 'POLL_ERROR', "HTTP {$response->status()} desde worker", [
                        'username' => $tiktokUniqueId,
                        'error_count' => $errorCount,
                    ]);

                    if ($errorCount >= self::MAX_ERRORS_BEFORE_STOP) {
                        $this->logger->disconnected('tiktok', $tiktokUniqueId, "Demasiados errores ({$errorCount}). Deteniendo.");
                        break;
                    }

                    sleep(self::POLL_INTERVAL_SECONDS);
                    continue;
                }

                $errorCount = 0; // reset en respuesta OK
                $messages = $response->json('messages', []);
                $since = now()->timestamp;

                foreach ($messages as $msg) {
                    $chatter = $msg['user'] ?? 'unknown';
                    $text = $msg['text'] ?? '';

                    if (empty($text)) {
                        continue;
                    }

                    $this->logger->messageReceived('tiktok', $tiktokUniqueId, $chatter, $text);

                    ProcessChatMessage::dispatch(
                        userId: $userId,
                        chatterUsername: $chatter,
                        message: $text,
                        platform: 'tiktok',
                    )->onQueue('tts');

                    $this->logger->messageDispatched('tiktok', $chatter, $text, $userId);
                }

            } catch (\Throwable $e) {
                $errorCount++;
                $this->logger->error('tiktok', 'EXCEPTION', $e->getMessage(), [
                    'username' => $tiktokUniqueId,
                    'error_count' => $errorCount,
                ]);

                if ($errorCount >= self::MAX_ERRORS_BEFORE_STOP) {
                    $this->logger->disconnected('tiktok', $tiktokUniqueId, "Excepción repetida ({$errorCount} veces). Deteniendo.");
                    break;
                }
            }

            sleep(self::POLL_INTERVAL_SECONDS);
        }
    }
}
