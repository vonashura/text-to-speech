<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, Billable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ── Relaciones ────────────────────────────────────────────────────

    public function streamSettings(): HasOne
    {
        return $this->hasOne(StreamSettings::class);
    }

    public function ttsMessages(): HasMany
    {
        return $this->hasMany(TtsMessage::class);
    }

    // ── Helpers de rol ────────────────────────────────────────────────

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPro(): bool
    {
        // Admins siempre tienen acceso Pro (ilimitado)
        return $this->isAdmin() || $this->subscribed('default');
    }

    // ── Límite de mensajes diarios (Plan Free) ────────────────────────
    // El plan Free permite hasta 50 mensajes por día.
    public const FREE_DAILY_LIMIT = 50;

    public function hasReachedDailyLimit(): bool
    {
        // Admins y Pro: mensajes ilimitados
        if ($this->isAdmin() || $this->isPro()) {
            return false;
        }

        $settings = $this->streamSettings;

        if (!$settings) {
            return false;
        }

        // Resetear el contador si es un nuevo día
        if ($settings->last_message_date?->isToday() === false) {
            $settings->update([
                'daily_message_count' => 0,
                'last_message_date' => now()->toDateString(),
            ]);

            return false;
        }

        return $settings->daily_message_count >= self::FREE_DAILY_LIMIT;
    }
}
