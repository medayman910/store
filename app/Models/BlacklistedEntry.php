<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlacklistedEntry extends Model
{
    public const TYPES = [
        'phone' => 'Téléphone',
        'ip' => 'Adresse IP',
    ];

    protected $fillable = [
        'type',
        'value',
        'reason',
        'blocked_attempts',
        'last_blocked_at',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'blocked_attempts' => 'integer',
        'last_blocked_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
