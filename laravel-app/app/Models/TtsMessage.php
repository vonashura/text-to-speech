<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de cada mensaje TTS procesado.
 * Usado para analytics del panel de Super Admin
 * y para el contador de límite diario del plan Free.
 */
class TtsMessage extends Model
{
    protected $fillable = [
        'user_id',
        'platform',
        'chatter_username',
        'message',
        'status',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
