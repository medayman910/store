<?php

namespace App\Services;

use App\Models\Product;

/**
 * Per-product Multi-piece offer ("Offre Duo"): strictly controlled from
 * Filament Admin (ProductForm / ProductsTable). Disabled by default unless
 * explicitly enabled on a product.
 */
class BundleOffer
{
    public const LABEL = 'OFFRE-DUO';

    public static function forProduct(?Product $product): array
    {
        if (! $product || ! (bool) $product->duo_offer_enabled) {
            return [
                'enabled' => false,
                'min_qty' => 2,
                'percent' => 0.0,
            ];
        }

        $minQty = max(2, (int) ($product->duo_offer_min_qty ?: 2));
        $percent = max(0.0, min(50.0, (float) ($product->duo_offer_percent ?? 0)));

        return [
            'enabled' => $percent > 0,
            'min_qty' => $minQty,
            'percent' => $percent,
        ];
    }

    public static function discountForProduct(?Product $product, float $subtotal, int $totalQty): float
    {
        $cfg = self::forProduct($product);
        if (! $cfg['enabled'] || $totalQty < $cfg['min_qty'] || $subtotal <= 0) {
            return 0.0;
        }

        return round($subtotal * ($cfg['percent'] / 100), 2);
    }
}
