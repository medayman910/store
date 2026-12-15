<?php

namespace App\Models;

use App\Services\BundleOffer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class AbandonedCheckout extends Model
{
    public const STATUSES = [
        'abandoned' => 'Abandonné',
        'contacted' => 'Relancé',
        'recovered' => 'Récupéré',
        'lost' => 'Perdu',
    ];

    protected $fillable = [
        'session_id',
        'customer_name',
        'customer_phone',
        'normalized_phone',
        'city',
        'address',
        'notes',
        'locale',
        'items_json',
        'primary_item_summary',
        'estimated_total',
        'status',
        'converted_order_id',
        'source_url',
        'source_ip',
        'reminded_at',
        'reminder_count',
        'recovery_notes',
        'last_activity_at',
    ];

    protected $casts = [
        'items_json' => 'array',
        'estimated_total' => 'decimal:2',
        'reminded_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '212' . substr($digits, 1);
        }

        return $digits;
    }

    public function buildWhatsAppRecoveryText(): string
    {
        $name = trim((string) ($this->customer_name ?: ''));
        $item = trim((string) ($this->primary_item_summary ?: 'votre sac ADRIN'));
        $total = number_format((float) $this->estimated_total, 0, ',', ' ');

        if ($this->locale === 'ar') {
            $greet = $name !== '' ? "مرحباً {$name}" : 'مرحباً';

            return "{$greet}، معكِ فريق دار ADRIN.\nلاحظنا أنكِ بدأتِ طلب {$item} ({$total} MAD) ولم يكتمل التأكيد.\nهل ترغبين في تأكيد الطلب الآن؟ الدفع عند الاستلام مع إمكانية المعاينة قبل الدفع.";
        }

        $greet = $name !== '' ? "Bonjour {$name}" : 'Bonjour';

        return "{$greet}, ici la conciergerie Maison ADRIN.\nNous avons remarqué que votre sélection {$item} ({$total} MAD) est restée en attente.\nSouhaitez-vous que nous finalisions votre commande en paiement à la livraison (vérification avant paiement) ?";
    }

    public function buildWhatsAppRecoveryUrl(): string
    {
        $phone = $this->normalized_phone ?: self::normalizePhone((string) $this->customer_phone);

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($this->buildWhatsAppRecoveryText());
    }

    public function convertToOrder(): Order
    {
        if ($this->convertedOrder) {
            return $this->convertedOrder;
        }

        return DB::transaction(function () {
            $items = is_array($this->items_json) ? $this->items_json : [];
            $subtotal = 0.0;
            $discountAmount = 0.0;
            $discountCode = null;
            $resolvedLines = [];

            foreach ($items as $row) {
                $variantId = (int) ($row['variant_id'] ?? 0);
                $qty = max(1, (int) ($row['quantity'] ?? 1));
                $variant = $variantId > 0 ? ProductVariant::with(['product', 'color'])->find($variantId) : null;

                if ($variant && $variant->product) {
                    $unitPrice = (float) $variant->effective_price;
                    $unitCost = (float) $variant->effective_cost;
                    $lineTotal = $unitPrice * $qty;
                    $subtotal += $lineTotal;
                    $resolvedLines[] = [
                        'variant' => $variant,
                        'product_id' => $variant->product_id,
                        'product_variant_id' => $variant->id,
                        'product_name' => $variant->product->name_fr,
                        'color_name' => $variant->color?->name_fr,
                        'sku' => $variant->sku,
                        'unit_price' => $unitPrice,
                        'unit_cost' => $unitCost,
                        'quantity' => $qty,
                        'line_total' => $lineTotal,
                    ];
                } else {
                    $unitPrice = (float) ($row['price'] ?? 0);
                    $lineTotal = $unitPrice * $qty;
                    $subtotal += $lineTotal;
                    $resolvedLines[] = [
                        'variant' => null,
                        'product_id' => $row['product_id'] ?? null,
                        'product_variant_id' => null,
                        'product_name' => (string) ($row['name'] ?? 'Pièce ADRIN'),
                        'color_name' => $row['color'] ?? null,
                        'sku' => (string) ($row['sku'] ?? 'ADR-REC'),
                        'unit_price' => $unitPrice,
                        'unit_cost' => 0,
                        'quantity' => $qty,
                        'line_total' => $lineTotal,
                    ];
                }
            }

            if (count($resolvedLines) === 1 && $resolvedLines[0]['variant']?->product) {
                $discountAmount = BundleOffer::discountForProduct(
                    $resolvedLines[0]['variant']->product,
                    $subtotal,
                    $resolvedLines[0]['quantity']
                );
                if ($discountAmount > 0) {
                    $discountCode = BundleOffer::LABEL;
                }
            }

            $shipping = ShippingZone::resolveForCity($this->city);
            $shippingFee = (float) ($shipping['fee'] ?? 0);
            $total = max(0, $subtotal - $discountAmount) + $shippingFee;

            $customer = Customer::firstOrCreate(
                ['phone' => trim((string) $this->customer_phone)],
                [
                    'full_name' => trim((string) ($this->customer_name ?: 'Client ADRIN')),
                    'city' => trim((string) ($this->city ?: 'Maroc')),
                    'address' => trim((string) ($this->address ?: 'À confirmer')),
                ]
            );

            $order = Order::create([
                'reference' => Order::generateReference(),
                'customer_id' => $customer->id,
                'customer_name' => trim((string) ($this->customer_name ?: 'Client ADRIN')),
                'customer_phone' => trim((string) $this->customer_phone),
                'city' => trim((string) ($this->city ?: 'Maroc')),
                'address' => trim((string) ($this->address ?: 'À confirmer')),
                'notes' => trim(($this->notes ? $this->notes . ' · ' : '') . '[Récupéré depuis panier abandonné]'),
                'status' => 'nouvelle',
                'payment_method' => 'cod',
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'discount_amount' => $discountAmount,
                'discount_code' => $discountCode,
                'total' => $total,
                'total_cost' => 0,
                'source_ip' => $this->source_ip,
            ]);

            $totalCost = 0.0;
            foreach ($resolvedLines as $line) {
                $totalCost += ($line['unit_cost'] * $line['quantity']);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'product_name' => $line['product_name'],
                    'color_name' => $line['color_name'],
                    'sku' => $line['sku'],
                    'unit_price' => $line['unit_price'],
                    'unit_cost' => $line['unit_cost'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                if ($line['variant'] && $line['variant']->stock_quantity >= $line['quantity']) {
                    $line['variant']->decrement('stock_quantity', $line['quantity']);
                }
            }

            $order->update(['total_cost' => $totalCost]);
            $customer->increment('orders_count');
            $customer->increment('total_spent', $total);

            $this->update([
                'status' => 'recovered',
                'converted_order_id' => $order->id,
            ]);

            return $order;
        });
    }
}
