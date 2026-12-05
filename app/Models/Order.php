<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'nouvelle' => 'Nouvelle commande',
        'a_confirmer' => 'À confirmer',
        'confirmee' => 'Confirmée',
        'en_preparation' => 'En préparation',
        'expediee' => 'Expédiée',
        'livree' => 'Livrée',
        'annulee' => 'Annulée',
        'retournee' => 'Retournée',
    ];

    public const STATUS_COLORS = [
        'nouvelle' => 'info',
        'a_confirmer' => 'warning',
        'confirmee' => 'primary',
        'en_preparation' => 'gray',
        'expediee' => 'info',
        'livree' => 'success',
        'annulee' => 'danger',
        'retournee' => 'danger',
    ];

    public const ORDER_TYPES = [
        'web_cod' => 'Site Web (COD)',
        'whatsapp' => 'WhatsApp',
        'instagram' => 'Instagram',
        'atelier' => 'Téléphone / Atelier',
    ];

    protected $fillable = [
        'reference', 'customer_id', 'customer_name', 'customer_phone', 'city', 'address',
        'notes', 'status', 'order_type', 'payment_method', 'subtotal', 'shipping_fee', 'discount_amount',
        'discount_code', 'total', 'total_cost', 'source_ip',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (blank($order->reference)) {
                $order->reference = self::generateReference();
            }
            if (blank($order->order_type)) {
                $order->order_type = 'web_cod';
            }
            if (blank($order->customer_id) && filled($order->customer_phone)) {
                $customer = Customer::firstOrCreate(
                    ['phone' => trim($order->customer_phone)],
                    [
                        'full_name' => $order->customer_name,
                        'city' => $order->city,
                        'address' => $order->address,
                    ]
                );
                $order->customer_id = $customer->id;
            }
        });
    }

    public function recalculateTotals(): void
    {
        $this->load('items');
        $subtotal = (float) $this->items->sum('line_total');
        $totalCost = (float) $this->items->sum(fn (OrderItem $i) => (float) $i->unit_cost * (int) $i->quantity);
        $total = max(0, $subtotal - (float) $this->discount_amount) + (float) $this->shipping_fee;

        $this->updateQuietly([
            'subtotal' => $subtotal,
            'total_cost' => $totalCost,
            'total' => $total,
        ]);

        if ($this->customer_id) {
            $customer = Customer::find($this->customer_id);
            if ($customer) {
                $customer->update([
                    'orders_count' => $customer->orders()->count(),
                    'total_spent' => (float) $customer->orders()->whereNotIn('status', ['annulee', 'retournee'])->sum('total'),
                ]);
            }
        }
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getOrderTypeLabelAttribute(): string
    {
        return self::ORDER_TYPES[$this->order_type] ?? $this->order_type;
    }

    public function getItemsSummaryAttribute(): string
    {
        return $this->items
            ->map(fn (OrderItem $i) => trim("{$i->product_name}" . ($i->color_name ? " ({$i->color_name})" : '') . " ×{$i->quantity}"))
            ->implode(', ');
    }

    public function getEstimatedProfitAttribute(): float
    {
        return max(0, (float) $this->subtotal - (float) $this->discount_amount - (float) $this->total_cost);
    }

    public static function generateReference(): string
    {
        do {
            $ref = 'ADR-' . now()->format('Y') . '-' . random_int(1000, 9999);
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }
}
