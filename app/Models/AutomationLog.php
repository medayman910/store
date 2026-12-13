<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'rule',
        'channel',
        'order_id',
        'recipient',
        'status',
        'message',
        'payload',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function record(
        string $rule,
        string $channel,
        string $status,
        string $message,
        ?int $orderId = null,
        ?string $recipient = null,
        ?array $payload = null
    ): self {
        return static::create([
            'rule' => $rule,
            'channel' => $channel,
            'order_id' => $orderId,
            'recipient' => $recipient,
            'status' => $status,
            'message' => $message,
            'payload' => $payload,
            'created_at' => now(),
        ]);
    }
}
