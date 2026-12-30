<?php

namespace App\Models;

use App\Services\StoreCacheService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class ProductBundle extends Model
{
    protected $fillable = [
        'name_fr',
        'badge_fr',
        'subtitle_fr',
        'bundle_price',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'bundle_price' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        $flush = static function (): void {
            try {
                app(StoreCacheService::class)->clearStorefrontData();
            } catch (\Throwable) {
                // Safe during migrations or fresh installs
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_bundle_items')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order')
            ->orderBy('products.sort_order');
    }

    public function targetProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_bundle_targets')
            ->withTimestamps();
    }

    public function getRegularTotalAttribute(): float
    {
        $products = $this->relationLoaded('products') ? $this->products : $this->products()->get();

        return round((float) $products->sum(fn (Product $p) => (float) $p->price), 2);
    }

    public function getSavingsAmountAttribute(): float
    {
        return max(0.0, round($this->regular_total - (float) $this->bundle_price, 2));
    }

    public function getSavingsPercentAttribute(): int
    {
        $regular = $this->regular_total;
        if ($regular <= 0 || $this->savings_amount <= 0) {
            return 0;
        }

        return (int) round(($this->savings_amount / $regular) * 100);
    }

    /**
     * Active Packs/Duos that should appear on a given product page.
     * If targetProducts is set on a bundle, it displays ONLY on those product pages.
     * If targetProducts is empty, it displays automatically on all included products' pages.
     *
     * @return EloquentCollection<int, self>
     */
    public static function activeForProduct(Product $product): EloquentCollection
    {
        $candidates = static::query()
            ->where('is_active', true)
            ->with([
                'products' => fn ($q) => $q->where('is_active', true)->with(['variants.color']),
                'targetProducts:id',
            ])
            ->where(function ($q) use ($product) {
                $q->whereHas('targetProducts', fn ($tq) => $tq->where('products.id', $product->id))
                    ->orWhere(function ($autoQ) use ($product) {
                        $autoQ->whereDoesntHave('targetProducts')
                            ->whereHas('products', fn ($pq) => $pq->where('products.id', $product->id));
                    });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $candidates->filter(function (self $bundle): bool {
            if ($bundle->products->count() < 2) {
                return false;
            }

            // Every product in the pack must have at least 1 active purchasable variant
            foreach ($bundle->products as $p) {
                $activeVars = $p->variants->where('is_active', true);
                if ($activeVars->isEmpty()) {
                    return false;
                }
                $hasBuyable = $activeVars->contains(fn (ProductVariant $v) => $v->stock_quantity > 0 || (bool) $p->allow_preorder);
                if (! $hasBuyable) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * Server-side pricing calculation for a validated list of ProductVariants belonging to this Pack.
     *
     * @param  Collection<int, ProductVariant>  $variants
     */
    public function calculateServerPricing(Collection $variants): array
    {
        $subtotal = round((float) $variants->sum(fn (ProductVariant $v) => (float) $v->effective_price), 2);
        $finalPrice = max(0.0, round((float) $this->bundle_price, 2));
        $discountAmount = max(0.0, round($subtotal - $finalPrice, 2));

        return [
            'subtotal' => $subtotal,
            'bundle_price' => $finalPrice,
            'discount_amount' => $discountAmount,
            'discount_code' => $discountAmount > 0 ? ('PACK-' . $this->id) : null,
        ];
    }
}
