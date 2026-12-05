<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'color_id', 'sku', 'stock_quantity',
        'price_override', 'cost_override', 'variant_image', 'is_active',
    ];

    protected $casts = [
        'price_override' => 'decimal:2',
        'cost_override' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->price_override ?? $this->product?->price ?? 0);
    }

    public function getEffectiveCostAttribute(): float
    {
        return (float) ($this->cost_override ?? $this->product?->cost_price ?? 0);
    }
}
