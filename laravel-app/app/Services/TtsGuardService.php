<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Servicio de protección del pipeline TTS.
 *
 * La lógica de los 5 guards NO ha cambiado.
 * Lo único que cambia es el ORIGEN de la configuración:
 *   Antes → config('tts_guard.*') directamente
 *   Ahora → array $settings resuelto por StreamSettingsService
 *           (DB-first, con fallback a config())
 *
 * IMPORTANTE: Este servicio NO carga settings por sí solo.
 * Recibe el array $settings ya resuelto para mantener el SRP.
 *
 * Uso:
 *   $settings = $settingsService->getGuardSettings($userId, $logger);
 *   $reason   = $guard->check($userId, $chatter, $message, $settings);
 */
class TtsGuardService
{
    /**
     * Punto de entrada único.
     *
     * @param int    $userId
     * @param string $chatter
     * @param string $message
     * @param string $role     Rol del chatter: broadcaster|mod|vip|sub|viewer
     * @param array  $settings Resuelto por StreamSettingsService (DB + fallback)
     * @return string|null Razón del rechazo, o null si el mensaje pasa todos los guards
     */
    public function check(int $userId, string $chatter, string $message, string $role, array $settings): ?string
    {
        $trimmed = trim($message);

        // 0. tts_enabled
        if (!($settings['tts_enabled'] ?? true)) {
            return 'tts_disabled';
        }

        // 1. Longitud mínima
        if ($reason = $this->checkMinLength($trimmed, $settings)) {
            return $reason;
        }

        // 2. Longitud máxima
        if ($reason = $this->checkMaxLength($trimmed, $settings)) {
            return $reason;
        }

        // 3. Rol permitido
        if ($reason = $this->checkRole($role, $settings)) {
            return $reason;
        }

        // 4. Cooldown por usuario
        if ($reason = $this->checkCooldown($userId, $chatter, $settings)) {
            return $reason;
        }

        // 5. Mensaje duplicado
        if ($reason = $this->checkDuplicate($userId, $chatter, $trimmed, $settings)) {
            return $reason;
        }

        // 6. Rate limit global del canal
        if ($reason = $this->checkGlobalRateLimit($userId, $settings)) {
            return $reason;
        }

        // ✔ Todo OK — registrar cooldown, duplicado y contador global
        $this->setCooldown($userId, $chatter, $settings);
        $this->setLastMessage($userId, $chatter, $trimmed, $settings);
        $this->incrementGlobalCounter($userId, $settings);

        return null;
    }

    // ── Comprobaciones individuales ───────────────────────────────────────────

    private function checkMinLength(string $message, array $s): ?string
    {
        $min = $s['min_message_length'] ?? config('tts_guard.min_message_length', 3);
        if ($min > 0 && mb_strlen($message) < $min) {
            return 'too_short';
        }
        return null;
    }

    private function checkMaxLength(string $message, array $s): ?string
    {
        $max = $s['max_message_length'] ?? config('tts_guard.max_message_length', 150);
        if ($max > 0 && mb_strlen($message) > $max) {
            return 'too_long (' . mb_strlen($message) . ' > ' . $max . ')';
        }
        return null;
    }

    /**
     * Comprobación de rol.
     *
     * - Si allowed_roles es null/vacío → todos los roles pasan (backward compat)
     * - Si allowed_roles está definido → solo los roles listados pasan
     * - TikTok siempre llega como 'viewer'; si no hay allowed_roles, pasa
     * - broadcaster siempre está permitido (nunca bloquear al streamer)
     */
    private function checkRole(string $role, array $s): ?string
    {
        $allowedRoles = $s['allowed_roles'] ?? null;

        // Normalizar: el driver de caché de base de datos puede devolver string JSON
        if (is_string($allowedRoles)) {
            $allowedRoles = json_decode($allowedRoles, true) ?? [];
        }

        if (empty($allowedRoles)) {
            return null; // Sin restricción → todos pasan
        }

        // El broadcaster nunca es bloqueado, independientemente de la configuración
        if ($role === 'broadcaster') {
            return null;
        }

        if (!in_array($role, (array) $allowedRoles, true)) {
            return "role_not_allowed (role:{$role}, allowed:" . implode(',', $allowedRoles) . ')';
        }

        return null;
    }

    private function checkCooldown(int $userId, string $chatter, array $s): ?string
    {
        $seconds = $s['user_cooldown_seconds'] ?? config('tts_guard.user_cooldown_seconds', 10);

        if ($seconds <= 0) {
            return null;
        }

        if (Cache::has("tts.cooldown.{$userId}.{$chatter}")) {
            return 'cooldown (' . $chatter . ')';
        }

        return null;
    }

    private function checkDuplicate(int $userId, string $chatter, string $message, array $s): ?string
    {
        $seconds = $s['duplicate_window_seconds'] ?? config('tts_guard.duplicate_window_seconds', 30);

        if ($seconds <= 0) {
            return null;
        }

        $last = Cache::get("tts.duplicate.{$userId}.{$chatter}");

        if ($last !== null && $last === $message) {
            return 'duplicate (' . $chatter . ')';
        }

        return null;
    }

    private function checkGlobalRateLimit(int $userId, array $s): ?string
    {
        $limit = $s['global_rate_limit'] ?? config('tts_guard.global_rate_limit', 5);
        $window = $s['global_rate_window_seconds'] ?? config('tts_guard.global_rate_window_seconds', 10);

        if ($limit <= 0) {
            return null;
        }

        $current = Cache::get("tts.global.{$userId}", 0);

        if ($current >= $limit) {
            return "rate_limit (global {$current}/{$limit} en {$window}s)";
        }

        return null;
    }

    // ── Registro de estado post-validación ───────────────────────────────────

    private function setCooldown(int $userId, string $chatter, array $s): void
    {
        $seconds = $s['user_cooldown_seconds'] ?? config('tts_guard.user_cooldown_seconds', 10);

        if ($seconds > 0) {
            Cache::put("tts.cooldown.{$userId}.{$chatter}", true, now()->addSeconds($seconds));
        }
    }

    private function setLastMessage(int $userId, string $chatter, string $message, array $s): void
    {
        $seconds = $s['duplicate_window_seconds'] ?? config('tts_guard.duplicate_window_seconds', 30);

        if ($seconds > 0) {
            Cache::put("tts.duplicate.{$userId}.{$chatter}", $message, now()->addSeconds($seconds));
        }
    }

    private function incrementGlobalCounter(int $userId, array $s): void
    {
        $limit = $s['global_rate_limit'] ?? config('tts_guard.global_rate_limit', 5);
        $window = $s['global_rate_window_seconds'] ?? config('tts_guard.global_rate_window_seconds', 10);

        if ($limit <= 0) {
            return;
        }

        $key = "tts.global.{$userId}";

        if (!Cache::has($key)) {
            Cache::put($key, 1, now()->addSeconds($window));
        } else {
            Cache::increment($key);
        }
    }

    // ── Helper público para tests ─────────────────────────────────────────────

    public function clearFor(int $userId, string $chatter): void
    {
        Cache::forget("tts.cooldown.{$userId}.{$chatter}");
        Cache::forget("tts.duplicate.{$userId}.{$chatter}");
        Cache::forget("tts.global.{$userId}");
    }
}
