<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla de registro de mensajes TTS procesados.
 * Útil para analytics del Super Admin y auditoría.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('tts_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform');             // 'twitch' | 'tiktok'
            $table->string('chatter_username');     // Nombre del usuario del chat
            $table->text('message');                // Contenido del mensaje
            $table->string('status')->default('processed'); // processed|filtered|error
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tts_messages');
    }
};
