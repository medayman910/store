<?php

namespace App\Services;

use App\Models\DiscountCode;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Session;

class CartService
{
    private const SESSION_KEY = 'adrin_cart_items';
    private const PROMO_KEY = 'adrin_cart_promo';

    public function getItems(): array
    {
        $raw = Session::get(self::SESSION_KEY, []);
        $items = [];

        foreach ($raw as $variantId => $qty) {
            $variant = ProductVariant::with(['product', 'color'])->find($variantId);
            if (! $variant || ! $variant->product || ! $variant->product->is_active) {
                continue;
            }
            $isPreorder = $variant->stock_quantity <= 0 && (bool) $variant->product->allow_preorder;
            $maxAllowed = $isPreorder ? 5 : max(1, (int) $variant->stock_quantity);
            $clampedQty = max(1, min((int) $qty, $maxAllowed));
            $unitPrice = $variant->effective_price;
            $items[] = [
                'variant_id' => $variant->id,
                'product_id' => $variant->product->id,
                'slug' => $variant->product->slug,
                'name' => $variant->product->localized('name', app()->getLocale()),
                'color' => $variant->color?->getName(app()->getLocale()) ?? '',
                'sku' => $variant->sku,
                'image' => $variant->product->imageUrl($variant->variant_image ?: $variant->product->primary_image),
                'unit_price' => $unitPrice,
                'unit_cost' => $variant->effective_cost,
                'quantity' => $clampedQty,
                'stock' => $variant->stock_quantity,
                'is_preorder' => $isPreorder,
                'line_total' => $unitPrice * $clampedQty,
            ];
        }

        return $items;
    }

    public function add(int $variantId, int $qty = 1): array
    {
        $variant = ProductVariant::with('product')->findOrFail($variantId);
        $canPreorder = (bool) ($variant->product?->allow_preorder);
        if (! $variant->is_active || ($variant->stock_quantity <= 0 && ! $canPreorder)) {
            throw new \RuntimeException('Cette teinte est actuellement en rupture de stock.');
        }

        $raw = Session::get(self::SESSION_KEY, []);
        $current = (int) ($raw[$variantId] ?? 0);
        $cap = $variant->stock_quantity > 0 ? $variant->stock_quantity : 5;
        $next = min($cap, $current + max(1, $qty));
        $raw[$variantId] = $next;
        Session::put(self::SESSION_KEY, $raw);

        return $this->summary();
    }

    public function update(int $variantId, int $qty): array
    {
        $raw = Session::get(self::SESSION_KEY, []);
        if ($qty <= 0) {
            unset($raw[$variantId]);
        } else {
            $variant = ProductVariant::find($variantId);
            if ($variant) {
                $raw[$variantId] = min(max(1, $variant->stock_quantity), $qty);
            }
        }
        Session::put(self::SESSION_KEY, $raw);

        return $this->summary();
    }

    public function remove(int $variantId): array
    {
        $raw = Session::get(self::SESSION_KEY, []);
        unset($raw[$variantId]);
        Session::put(self::SESSION_KEY, $raw);

        return $this->summary();
    }

    public function applyPromo(?string $code): array
    {
        $clean = strtoupper(trim((string) $code));
        if ($clean === '') {
            Session::forget(self::PROMO_KEY);
            return ['valid' => true, 'message' => null, 'summary' => $this->summary()];
        }

        $promo = DiscountCode::where('code', $clean)->where('is_active', true)->first();
        if (! $promo) {
            return ['valid' => false, 'message' => 'Code promotionnel invalide.', 'summary' => $this->summary()];
        }

        $subtotal = collect($this->getItems())->sum('line_total');
        if ($promo->calculateDiscount((float) $subtotal) <= 0) {
            return ['valid' => false, 'message' => 'Ce code ne s’applique pas à votre panier actuel.', 'summary' => $this->summary()];
        }

        Session::put(self::PROMO_KEY, $promo->code);
        return ['valid' => true, 'message' => "Code {$promo->code} appliqué.", 'summary' => $this->summary()];
    }

    public function clear(): void
    {
        Session::forget([self::SESSION_KEY, self::PROMO_KEY]);
    }

    public function summary(): array
    {
        $items = $this->getItems();
        $subtotal = (float) collect($items)->sum('line_total');
        $count = (int) collect($items)->sum('quantity');
        $promoCode = Session::get(self::PROMO_KEY);
        $discount = 0.0;

        if ($promoCode) {
            $promo = DiscountCode::where('code', $promoCode)->first();
            $discount = $promo ? $promo->calculateDiscount($subtotal) : 0.0;
        }

        $bundleDiscount = 0.0;
        if (! empty($items)) {
            $grouped = collect($items)->groupBy('product_id');
            $products = Product::whereIn('id', $grouped->keys()->all())->get()->keyBy('id');
            foreach ($grouped as $productId => $rows) {
                $bundleDiscount += BundleOffer::discountForProduct(
                    $products->get($productId),
                    (float) $rows->sum('line_total'),
                    (int) $rows->sum('quantity')
                );
            }
            $bundleDiscount = round($bundleDiscount, 2);
        }
        $totalDiscount = min($subtotal, $discount + $bundleDiscount);

        $codes = array_filter([
            $discount > 0 ? $promoCode : null,
            $bundleDiscount > 0 ? BundleOffer::LABEL : null,
        ]);

        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
            'discount_code' => $codes ? implode('+', $codes) : null,
            'promo_discount' => $discount,
            'bundle_discount' => $bundleDiscount,
            'discount_amount' => $totalDiscount,
            'after_discount' => max(0, $subtotal - $totalDiscount),
        ];
    }
}
