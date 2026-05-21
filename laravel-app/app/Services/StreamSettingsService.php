<?php

namespace App\Services;

use App\Models\StreamSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Carga y cachea la configuración de TTS guard de un streamer.
 *
 * PRIORIDAD DE RESOLUCIÓN (de mayor a menor):
 *   1. Valor en stream_settings (BD, por usuario)
 *   2. Valor en config/tts_guard.php (sobreescrito por .env)
 *
 * Esta regla se aplica campo a campo:
 *   $value = $dbRow->tts_user_cooldown_seconds
 *            ?? config('tts_guard.user_cooldown_seconds');
 *
 * CACHÉ:
 *   La fila de BD se cachea 10 segundos (TTL configurable).
 *   El panel web debe llamar a clearCache($userId) al guardar cambios.
 *   Clave: "stream_settings_guard.{userId}"
 *
 * DISEÑO FUTURO:
 *   Cuando el panel web esté disponible, solo modifica stream_settings
 *   y llama a clearCache() — el resto del sistema no cambia.
 */
class StreamSettingsService
{
    private const CACHE_TTL_SECONDS = 10;
    private const CACHE_KEY_PREFIX = 'stream_settings_guard.';

    /**
     * Devuelve la configuración guard resuelta para un usuario.
     * Combina los valores de BD con los fallbacks de config().
     *
     * @return array{
     *   tts_enabled: bool,
     *   max_message_length: int,
     *   user_cooldown_seconds: int,
     *   global_rate_limit: int,
     *   global_rate_window_seconds: int,
     *   duplicate_window_seconds: int,
     *   min_message_length: int,
     *   allowed_roles: array|null,
     *   source: string,
     * }
     */
    public function getGuardSettings(int $userId, ChatLoggerService $logger): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . $userId;

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($userId, $logger) {
            return $this->resolve($userId, $logger);
        });
    }

    /**
     * Invalida la caché para un usuario concreto.
     * Debe llamarse desde el panel web al guardar cambios.
     */
    public function clearCache(int $userId): void
    {
        Cache::forget(self::CACHE_KEY_PREFIX . $userId);
        Log::debug("[StreamSettingsService] Cache invalidada para user #{$userId}.");
    }

    // ── Resolución interna ────────────────────────────────────────────────────

    private function resolve(int $userId, ChatLoggerService $logger): array
    {
        $db = StreamSettings::where('user_id', $userId)->first();
        $source = $db ? 'db' : 'fallback';

        // Normalizar allowed_roles: Eloquent cast devuelve array, pero el driver
        // de caché de base de datos puede reserializarlo como JSON string.
        $rawRoles = $db?->tts_allowed_roles;
        $allowedRoles = is_string($rawRoles)
            ? (json_decode($rawRoles, true) ?? null)
            : $rawRoles;   // null | array ya decodificado

        $settings = [
            'tts_enabled' => $db?->is_active ?? true,

            'max_message_length' => $db?->tts_max_message_length
                ?? config('tts_guard.max_message_length', 150),

            'user_cooldown_seconds' => $db?->tts_user_cooldown_seconds
                ?? config('tts_guard.user_cooldown_seconds', 10),

            'global_rate_limit' => $db?->tts_global_rate_limit
                ?? config('tts_guard.global_rate_limit', 5),

            'global_rate_window_seconds' => config('tts_guard.global_rate_window_seconds', 10),
            'duplicate_window_seconds' => config('tts_guard.duplicate_window_seconds', 30),
            'min_message_length' => config('tts_guard.min_message_length', 3),

            'allowed_roles' => $allowedRoles,   // null | array (siempre decodificado)

            'source' => $source,
        ];

        $logger->settingsLoaded($userId, $source, $settings);

        return $settings;
    }
}
