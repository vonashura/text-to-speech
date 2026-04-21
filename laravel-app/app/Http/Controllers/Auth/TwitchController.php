<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\StreamSettings;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;

/**
 * Controlador OAuth para Twitch.
 *
 * Configuración requerida en .env:
 *   TWITCH_CLIENT_ID=...
 *   TWITCH_CLIENT_SECRET=...
 *   TWITCH_REDIRECT_URI=https://tudominio.com/auth/twitch/callback
 *
 * Y en config/services.php:
 *   'twitch' => [...]
 */
class TwitchController extends Controller
{
    /**
     * Redirige al usuario a la página de autorización de Twitch.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('twitch')
            ->scopes(['user:read:email', 'chat:read'])
            ->redirect();
    }

    /**
     * Maneja el callback OAuth de Twitch.
     * Vincula la cuenta de Twitch al usuario autenticado.
     */
    public function callback(): RedirectResponse
    {
        $twitchUser = Socialite::driver('twitch')->user();

        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Crea o actualiza la configuración de stream con los datos de Twitch
        StreamSettings::updateOrCreate(
            ['user_id' => $user->id],
            [
                'twitch_id' => $twitchUser->getId(),
                'twitch_login' => $twitchUser->getNickname(),
                'twitch_access_token' => $twitchUser->token,
                'twitch_refresh_token' => $twitchUser->refreshToken,
            ]
        );

        return redirect()->route('dashboard')
            ->with('success', "Cuenta de Twitch (@{$twitchUser->getNickname()}) vinculada correctamente.");
    }

    /**
     * Desvincula la cuenta de Twitch del usuario.
     */
    public function disconnect(): RedirectResponse
    {
        $settings = auth()->user()->streamSettings;

        if ($settings) {
            $settings->update([
                'twitch_id' => null,
                'twitch_login' => null,
                'twitch_access_token' => null,
                'twitch_refresh_token' => null,
            ]);
        }

        return redirect()->route('dashboard')
            ->with('success', 'Cuenta de Twitch desvinculada.');
    }
}
