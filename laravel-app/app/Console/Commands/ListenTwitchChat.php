<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TwitchChatService;
use App\Services\ChatLoggerService;
use Illuminate\Console\Command;

/**
 * Artisan command para escuchar el chat de Twitch de un streamer.
 *
 * Este comando se ejecuta como proceso de larga duración.
 * Se lanza cuando el streamer activa el bot desde su dashboard.
 *
 * Uso:
 *   php artisan chat:listen {userId}
 *
 * Modo Test (TEST_MODE=true en .env):
 *   El servicio logueará la acción pero no conectará a Twitch.
 */
class ListenTwitchChat extends Command
{
    protected $signature = 'chat:listen {userId : ID del usuario en nuestra BD}';
    protected $description = 'Escucha el chat de Twitch de un streamer y procesa los mensajes TTS';

    public function handle(TwitchChatService $twitchService, ChatLoggerService $logger): int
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
            $this->line("  Vincula tu cuenta en: Dashboard → Configuración → Conectar con Twitch.");
            return self::FAILURE;
        }

        if (!$settings->is_active) {
            $this->warn("El bot del usuario #{$userId} está desactivado. Actívalo desde el dashboard.");
            return self::SUCCESS;
        }

        if (config('app.test_mode', false)) {
            $this->warn('[TEST MODE] Modo de prueba activo. No se conectará a Twitch IRC real.');
            $logger->testModeActive();
        }

        $this->info("Conectando al canal de Twitch: #{$settings->twitch_login}...");
        $this->line("  User ID  : #{$userId}");
        $this->line("  Canal    : #{$settings->twitch_login}");
        $this->line("  Test Mode: " . (config('app.test_mode', false) ? 'SÍ' : 'NO'));

        // Proceso bloqueante (loop de escucha IRC)
        $twitchService->listenToChannel($settings->twitch_login, $userId);

        return self::SUCCESS;
    }
}
