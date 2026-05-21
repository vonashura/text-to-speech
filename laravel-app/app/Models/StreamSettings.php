<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Configuración de stream de cada usuario.
 * Contiene integraciones con Twitch/TikTok,
 * preferencias de TTS y el overlay token único.
 */
class StreamSettings extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'twitch_id',
        'twitch_login',
        'twitch_access_token',
        'twitch_refresh_token',
        'tiktok_unique_id',
        'is_active',
        'tts_volume',
        'tts_speed',
        'tts_voice',
        'overlay_token',
        'daily_message_count',
        'last_message_date',
        // ── Guard columns (añadidas en migración 2026_04_27) ───────────────────
        'tts_max_message_length',
        'tts_user_cooldown_seconds',
        'tts_global_rate_limit',
        'tts_allowed_roles',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'tts_volume' => 'decimal:2',
            'last_message_date' => 'date',
            'tts_allowed_roles' => 'array',   // JSON → PHP array automático
        ];
    }

    // ── Relaciones ────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Boot: generación automática de overlay token ──────────────────

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (StreamSettings $settings) {
            if (empty($settings->overlay_token)) {
                $settings->overlay_token = Str::random(40);
            }
        });
    }

    // ── Helper: URL pública del overlay para OBS ──────────────────────

    public function overlayUrl(): string
    {
        return route('overlay.show', ['token' => $this->overlay_token]);
    }

    // ── Voces disponibles (Google Cloud TTS, locale es-ES) ───────────

    public static function availableVoices(): array
    {
        return [
            'es-ES-Standard-A' => 'Español ES - Estándar A (Femenino)',
            'es-ES-Standard-B' => 'Español ES - Estándar B (Masculino)',
            'es-ES-Standard-C' => 'Español ES - Estándar C (Femenino)',
            'es-ES-Standard-D' => 'Español ES - Estándar D (Femenino)',
            'es-ES-Standard-E' => 'Español ES - Estándar E (Masculino)',
            'es-ES-Neural2-A' => 'Español ES - Neural2 A (Femenino)',
            'es-ES-Neural2-B' => 'Español ES - Neural2 B (Masculino)',
            'es-ES-Neural2-C' => 'Español ES - Neural2 C (Femenino)',
            'es-ES-Neural2-D' => 'Español ES - Neural2 D (Femenino)',
        ];
    }
}
