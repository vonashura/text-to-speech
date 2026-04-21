<?php

namespace App\Http\Controllers;

use App\Models\StreamSettings;
use Illuminate\Http\Request;

/**
 * Controlador del Overlay de OBS.
 *
 * Sirve la página HTML pura que el streamer añade como
 * "Browser Source" en OBS Studio / Streamlabs.
 *
 * La URL es pública pero firmada con un token único por usuario,
 * de forma que nadie puede acceder al overlay de otro streamer.
 *
 * Formato de URL: /overlay/{token}
 */
class OverlayController extends Controller
{
    /**
     * Muestra la página del overlay de OBS.
     * Esta ruta NO usa Inertia — devuelve una Blade view pura
     * para máxima compatibilidad con OBS Browser Source.
     */
    public function show(string $token)
    {
        // Validar que el token existe y pertenece a algún usuario
        $settings = StreamSettings::where('overlay_token', $token)->firstOrFail();

        return view('overlay', [
            'settings' => $settings,
            'token' => $token,
            'reverbKey' => config('reverb.apps.apps.0.key', config('broadcasting.connections.reverb.key', '')),
            'reverbHost' => config('reverb.apps.apps.0.options.host', '127.0.0.1'),
            'reverbPort' => config('reverb.apps.apps.0.options.port', 8080),
        ]);
    }
}
