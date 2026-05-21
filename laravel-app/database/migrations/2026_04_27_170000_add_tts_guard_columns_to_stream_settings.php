<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Añade columnas de control dinámico del TtsGuard a stream_settings.
 *
 * DISEÑO:
 *   - Todas las columnas son nullable → null significa "usar el fallback de config()".
 *   - La lógica de resolución está en StreamSettingsService::getGuardSettings(),
 *     no aquí. La BD solo almacena la intención del streamer.
 *   - user_enabled mapea a la intención del streamer de activar/desactivar TTS
 *     independientemente del campo is_active (que es el toggle global del bot).
 *
 * Backward compat:
 *   - Ninguna columna existente es modificada.
 *   - Ningún código existente se rompe (las columnas son nullable con default null).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('stream_settings', function (Blueprint $table) {

            // ── Control dinámico del TtsGuard ──────────────────────────────────
            // null → usar el valor de config/tts_guard.php / .env (fallback)
            // valor → sobreescribe el fallback para este streamer en concreto

            $table->unsignedSmallInteger('tts_max_message_length')
                ->nullable()
                ->after('tts_voice')
                ->comment('null = usar config(tts_guard.max_message_length)');

            $table->unsignedSmallInteger('tts_user_cooldown_seconds')
                ->nullable()
                ->after('tts_max_message_length')
                ->comment('null = usar config(tts_guard.user_cooldown_seconds)');

            $table->unsignedSmallInteger('tts_global_rate_limit')
                ->nullable()
                ->after('tts_user_cooldown_seconds')
                ->comment('null = usar config(tts_guard.global_rate_limit)');

            // JSON array de roles permitidos: ["subscriber","vip","moderator"]
            // null = todos los roles pueden usarlo (sin restricción)
            $table->json('tts_allowed_roles')
                ->nullable()
                ->after('tts_global_rate_limit')
                ->comment('null = sin restricción de roles');
        });
    }

    public function down(): void
    {
        Schema::table('stream_settings', function (Blueprint $table) {
            $table->dropColumn([
                'tts_max_message_length',
                'tts_user_cooldown_seconds',
                'tts_global_rate_limit',
                'tts_allowed_roles',
            ]);
        });
    }
};
