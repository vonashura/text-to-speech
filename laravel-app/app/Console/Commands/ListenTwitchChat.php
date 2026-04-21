<?php

namespace App\Console\Commands;

use App\Models\StreamSettings;
use App\Models\User;
use App\Services\TwitchChatService;
use Illuminate\Console\Command;

/**
 * Artisan command para escuchar el chat de Twitch de un streamer.
 *
 * Este comando se ejecuta como proceso de larga duración gestionado
 * por Laravel Horizon (supervisor). Se lanza automáticamente cuando
 * el streamer activa el bot desde su dashboard.
 *
 * Uso:
 *   php artisan chat:listen twitch {user_id}
 */
class ListenTwitchChat extends Command
{
    protected $signature = 'chat:listen {userId : ID del usuario en nuestra BD}';
    protected $description = 'Escucha el chat de Twitch de un streamer y procesa los mensajes TTS';

    public function handle(TwitchChatService $twitchService): int
    {
        $userId = (int) $this->argument('userId');

        $user = User::with('streamSettings')->find($userId);

        if (!$user) {
            $this->error("Usuario #{$userId} no encontrado.");
            return self::FAILURE;
        }

        $settings = $user->streamSettings;

        if (!$settings?->twitch_login) {
            $this->error("El usuario #{$userId} no tiene una cuenta de Twitch vinculada.");
            return self::FAILURE;
        }

        if (!$settings->is_active) {
            $this->warn("El bot del usuario #{$userId} está desactivado. Actívalo desde el dashboard.");
            return self::SUCCESS;
        }

        $this->info("Conectando al canal de Twitch: #{$settings->twitch_login}...");

        // Este método es bloqueante (bucle infinito de escucha)
        $twitchService->listenToChannel($settings->twitch_login, $userId);

        return self::SUCCESS;
    }
}
