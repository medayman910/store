<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'product_variant_id', 'product_name',
        'color_name', 'sku', 'unit_price', 'unit_cost', 'quantity', 'line_total',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (OrderItem $item) {
            if ($item->product_variant_id) {
                $variant = ProductVariant::with(['product', 'color'])->find($item->product_variant_id);
                if ($variant && $variant->product) {
                    $item->product_id = $variant->product_id;
                    $item->product_name = $variant->product->name_fr;
                    $item->color_name = $variant->color?->name_fr;
                    $item->sku = $variant->sku;
                    if (! $item->unit_price || (float) $item->unit_price <= 0) {
                        $item->unit_price = $variant->effective_price;
                    }
                    $item->unit_cost = $variant->effective_cost;
                }
            }
            $item->quantity = max(1, (int) ($item->quantity ?: 1));
            $item->line_total = (float) $item->unit_price * $item->quantity;
        });

        static::saved(function (OrderItem $item) {
            $item->order?->recalculateTotals();
        });

        static::deleted(function (OrderItem $item) {
            $item->order?->recalculateTotals();
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
