<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TikTokChatService;
use App\Services\ChatLoggerService;
use Illuminate\Console\Command;

/**
 * Artisan command para escuchar el chat de TikTok Live de un streamer.
 *
 * Este comando conecta al worker Python que actúa como proxy de TikTok Live.
 * Es un proceso de larga duración que debe ser gestionado por el supervisor.
 *
 * Uso:
 *   php artisan chat:listen-tiktok {userId}
 */
class ListenTikTokChat extends Command
{
    protected $signature = 'chat:listen-tiktok {userId : ID del usuario en nuestra BD}';
    protected $description = 'Escucha el chat de TikTok Live de un streamer y procesa los mensajes TTS';

    public function handle(TikTokChatService $tiktokService, ChatLoggerService $logger): int
    {
        $userId = (int) $this->argument('userId');

        $user = User::with('streamSettings')->find($userId);

        if (!$user) {
            $this->error("Usuario #{$userId} no encontrado.");
            return self::FAILURE;
        }

        $settings = $user->streamSettings;

        if (empty($settings?->tiktok_unique_id)) {
            $this->error("El usuario #{$userId} no tiene un TikTok username configurado.");
            $this->line("  Ve a Configuración → TTS y rellena el campo \"TikTok Username\".");
            return self::FAILURE;
        }

        if (!$settings->is_active) {
            $this->warn("El bot del usuario #{$userId} está desactivado. Actívalo desde el dashboard.");
            return self::SUCCESS;
        }

        $this->info("Conectando al chat de TikTok Live: @{$settings->tiktok_unique_id}...");
        $logger->connected('tiktok', $settings->tiktok_unique_id, $userId);

        // Proceso bloqueante
        $tiktokService->listenToChannel($settings->tiktok_unique_id, $userId);

        return self::SUCCESS;
    }
}
