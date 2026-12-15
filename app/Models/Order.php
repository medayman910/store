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

    public const COMMERCIAL_STATUSES = [
        'new' => 'Nouvelle',
        'confirmation_pending' => 'En confirmation',
        'confirmed' => 'Confirmée',
        'completed' => 'Finalisée',
        'cancelled' => 'Annulée',
    ];

    public const FULFILLMENT_STATUSES = [
        'stock_allocation' => 'Allocation stock',
        'production_required' => 'Production atelier',
        'preparation' => 'En préparation',
        'quality_control' => 'Contrôle qualité',
        'packed' => 'Emballée',
        'ready_for_shipment' => 'Prête à expédier',
    ];

    public const LOGISTICS_STATUSES = [
        'not_shipped' => 'Non expédiée',
        'pickup_pending' => 'En attente ramassage',
        'shipped' => 'Expédiée',
        'in_transit' => 'En transit',
        'out_for_delivery' => 'En livraison',
        'delivered' => 'Livrée',
        'refused' => 'Refusée',
        'failed' => 'Échec livraison',
        'returned' => 'Retournée',
    ];

    public const FINANCIAL_STATUSES = [
        'unpaid' => 'Non encaissée',
        'cod_collected' => 'COD encaissé transporteur',
        'settlement_pending' => 'Règlement en attente',
        'settled' => 'Réglée',
        'refunded' => 'Remboursée',
    ];

    public const CANCELLATION_REASONS = [
        'Injoignable après plusieurs tentatives' => 'Injoignable après plusieurs tentatives',
        'Client a changé d’avis' => 'Client a changé d’avis',
        'Commande en double' => 'Commande en double',
        'Adresse invalide / hors zone' => 'Adresse invalide / hors zone',
        'Rupture de stock' => 'Rupture de stock',
        'Autre motif' => 'Autre motif',
    ];

    public const ORDER_TYPES = [
        'web_cod' => 'Site Web (COD)',
        'whatsapp' => 'WhatsApp',
        'instagram' => 'Instagram',
        'atelier' => 'Téléphone / Atelier',
    ];

    public const RISK_LEVELS = [
        'low' => 'Fiable',
        'medium' => 'À vérifier',
        'high' => 'Risque élevé',
    ];

    protected $fillable = [
        'reference', 'customer_id', 'customer_name', 'customer_phone', 'city', 'address',
        'notes', 'status', 'commercial_status', 'fulfillment_status', 'logistics_status', 'financial_status',
        'carrier_name', 'tracking_number', 'confirmation_attempts', 'callback_at', 'cancellation_reason', 'archived_at',
        'order_type', 'payment_method', 'subtotal', 'shipping_fee', 'discount_amount',
        'discount_code', 'total', 'total_cost', 'source_ip',
        'risk_score', 'risk_level', 'risk_flags',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'callback_at' => 'datetime',
        'archived_at' => 'datetime',
        'risk_score' => 'integer',
        'risk_flags' => 'array',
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

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderByDesc('created_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(OrderDocument::class)->orderByDesc('issued_at');
    }

    public function getPrimaryThumbnailUrlAttribute(): string
    {
        $first = $this->items->first();
        if ($first && $first->product) {
            return $first->product->imageUrl($first->product->primary_image);
        }

        return asset('images/adrin/adrin-classic.jpg');
    }

    public function getWhatsappConfirmUrlAttribute(): string
    {
        return app(\App\Services\OrderNotificationService::class)->buildWhatsappUrl($this, 'fr');
    }

    public function getNormalizedPhoneAttribute(): string
    {
        return preg_replace('/[^0-9]/', '', (string) $this->customer_phone);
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
