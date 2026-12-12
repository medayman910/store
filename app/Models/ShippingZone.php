<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    protected $fillable = ['city_name', 'aliases', 'fee', 'estimated_days', 'is_default', 'is_active'];

    protected $casts = [
        'fee' => 'decimal:2',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public static function resolveForCity(?string $cityInput): array
    {
        $clean = mb_strtolower(trim((string) $cityInput));
        $zones = static::where('is_active', true)->get();

        if ($clean !== '') {
            foreach ($zones as $zone) {
                $targets = array_filter(array_map(
                    fn ($v) => mb_strtolower(trim($v)),
                    array_merge([$zone->city_name], explode(',', (string) $zone->aliases))
                ));
                foreach ($targets as $t) {
                    if ($t !== '' && (str_contains($clean, $t) || str_contains($t, $clean))) {
                        $fee = (float) $zone->fee;
                        return [
                            'city' => trim((string) $cityInput),
                            'fee' => $fee,
                            'is_free' => $fee <= 0,
                            'estimated_days' => $zone->estimated_days ?: '24–72h',
                        ];
                    }
                }
            }
        }

        $default = $zones->firstWhere('is_default', true);
        $defaultFee = (float) ($default?->fee ?? 35);
        return [
            'city' => trim((string) $cityInput) ?: 'Maroc',
            'fee' => $defaultFee,
            'is_free' => $defaultFee <= 0,
            'estimated_days' => $default?->estimated_days ?? '24–72h',
        ];
    }
}
