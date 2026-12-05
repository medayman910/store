<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountCode extends Model
{
    protected $fillable = [
        'code', 'type', 'value', 'min_order_amount', 'max_uses',
        'uses_count', 'starts_at', 'expires_at', 'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function calculateDiscount(float $subtotal): float
    {
        if (! $this->is_active) {
            return 0;
        }
        if ($this->starts_at && now()->lt($this->starts_at)) {
            return 0;
        }
        if ($this->expires_at && now()->gt($this->expires_at)) {
            return 0;
        }
        if ($this->max_uses && $this->uses_count >= $this->max_uses) {
            return 0;
        }
        if ($this->min_order_amount && $subtotal < (float) $this->min_order_amount) {
            return 0;
        }

        if ($this->type === 'percent') {
            return round($subtotal * ((float) $this->value / 100), 2);
        }

        return min($subtotal, (float) $this->value);
    }
}
