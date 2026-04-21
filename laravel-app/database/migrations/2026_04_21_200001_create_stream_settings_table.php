<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla de configuración de stream por usuario.
 * Almacena tokens OAuth de Twitch, ID de TikTok,
 * configuraciones de TTS y contadores de mensajes.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('stream_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->unique();

            // --- Integraciones de plataformas ---
            $table->string('twitch_id')->nullable();
            $table->string('twitch_login')->nullable();
            $table->string('twitch_access_token')->nullable();
            $table->string('twitch_refresh_token')->nullable();
            $table->string('tiktok_unique_id')->nullable(); // @usuario de TikTok

            // --- Configuración TTS ---
            $table->boolean('is_active')->default(false);          // Bot ON/OFF
            $table->decimal('tts_volume', 3, 2)->default(1.00);   // 0.0 – 1.0
            $table->string('tts_speed')->default('normal');        // slow|normal|fast
            $table->string('tts_voice')->default('es-ES-Standard-A'); // Voz de Google/Polly

            // --- Overlay ---
            $table->string('overlay_token')->unique();             // Token único para URL de overlay

            // --- Contadores y límites (Plan Free) ---
            $table->unsignedInteger('daily_message_count')->default(0);
            $table->date('last_message_date')->nullable();         // Para reseteo diario

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stream_settings');
    }
};
