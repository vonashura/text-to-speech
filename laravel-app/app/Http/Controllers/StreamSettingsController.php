<?php

namespace App\Http\Controllers;

use App\Models\StreamSettings;
use Illuminate\Http\{JsonResponse, RedirectResponse, Request};

/**
 * Controlador de configuración del stream (TTS, integraciones, overlay).
 */
class StreamSettingsController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load('streamSettings');
        $settings = $user->streamSettings;
        $voices = StreamSettings::availableVoices();

        return view('settings.tts', compact('user', 'settings', 'voices'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => 'boolean',
            'tts_volume' => 'numeric|min:0|max:1',
            'tts_speed' => 'in:slow,normal,fast',
            'tts_voice' => 'string|max:100',
            'tiktok_unique_id' => 'nullable|string|max:100',
        ]);

        $user = $request->user();
        $settings = $user->streamSettings ?? StreamSettings::create(['user_id' => $user->id]);

        $settings->update($validated);

        return back()->with('success', 'Configuración guardada correctamente.');
    }

    public function toggleBot(Request $request): JsonResponse
    {
        $settings = $request->user()->streamSettings;

        if (!$settings) {
            return response()->json(['error' => 'Sin configuración'], 404);
        }

        $settings->update(['is_active' => !$settings->is_active]);

        return response()->json([
            'is_active' => $settings->is_active,
            'message' => $settings->is_active ? 'Bot TTS activado.' : 'Bot TTS desactivado.',
        ]);
    }

    public function regenerateOverlayToken(Request $request): JsonResponse
    {
        $settings = $request->user()->streamSettings;

        if (!$settings) {
            return response()->json(['error' => 'Sin configuración'], 404);
        }

        $settings->update(['overlay_token' => \Illuminate\Support\Str::random(40)]);

        return response()->json(['overlay_url' => $settings->overlayUrl()]);
    }
}
