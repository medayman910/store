<?php

namespace App\Services;

use App\Models\StoreSetting;

/**
 * Multi-piece offer ("Offre Duo"): a percentage discount applied server-side
 * when an order contains at least `min_qty` pieces. Configurable via StoreSetting.
 */
class BundleOffer
{
    public const LABEL = 'OFFRE-DUO';

    public static function config(): array
    {
        $enabled = (string) StoreSetting::getValue('bundle_enabled', '1') === '1';
        $minQty = max(2, (int) StoreSetting::getValue('bundle_min_qty', 2));
        $percent = (float) StoreSetting::getValue('bundle_discount_percent', 10);
        $percent = max(0, min(50, $percent));

        return [
            'enabled' => $enabled && $percent > 0,
            'min_qty' => $minQty,
            'percent' => $percent,
        ];
    }

    public static function discountFor(float $subtotal, int $totalQty): float
    {
        $cfg = self::config();
        if (! $cfg['enabled'] || $totalQty < $cfg['min_qty'] || $subtotal <= 0) {
            return 0.0;
        }

        return round($subtotal * ($cfg['percent'] / 100), 2);
    }
}
