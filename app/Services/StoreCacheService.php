<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\Color;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\Review;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class StoreCacheService
{
    public const KEY_HOME = 'adrin_home_payload';
    public const KEY_SITEMAP = 'adrin_sitemap_xml';
    public const KEY_SETTINGS = 'adrin_store_settings';
    public const KEY_COLLECTIONS = 'adrin_collections_list';
    public const KEY_COLORS = 'adrin_colors_list';

    public static function pdpKey(string $slug): string
    {
        return 'adrin_pdp_' . $slug;
    }

    public function clearStorefrontData(?string $onlyProductSlug = null): int
    {
        $cleared = 0;

        foreach ([self::KEY_HOME, self::KEY_SITEMAP, self::KEY_SETTINGS, self::KEY_COLLECTIONS, self::KEY_COLORS] as $key) {
            if (Cache::forget($key)) {
                $cleared++;
            }
        }

        if ($onlyProductSlug !== null && $onlyProductSlug !== '') {
            if (Cache::forget(self::pdpKey($onlyProductSlug))) {
                $cleared++;
            }

            return $cleared;
        }

        try {
            foreach (Product::pluck('slug') as $slug) {
                if (Cache::forget(self::pdpKey((string) $slug))) {
                    $cleared++;
                }
            }
        } catch (\Throwable) {
            // Safe fallback during migrations or fresh installs
        }

        return $cleared;
    }

    public function warmStorefrontData(): void
    {
        StoreSetting::allAsMap();

        Cache::remember(self::KEY_COLLECTIONS, 600, fn () => Collection::where('is_active', true)->orderBy('sort_order')->get());
        Cache::remember(self::KEY_COLORS, 600, fn () => Color::orderBy('sort_order')->get());
        Cache::remember(self::KEY_HOME, 300, function () {
            return [
                'products' => Product::with(['collection', 'variants.color'])
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(),
                'collections' => Collection::where('is_active', true)->orderBy('sort_order')->get(),
                'announcement' => HomepageSection::getBlock('announcement'),
                'hero' => HomepageSection::getBlock('hero_slides'),
                'atelier' => HomepageSection::getBlock('atelier'),
                'lifestyleSection' => HomepageSection::where('key', 'lifestyle_looks')->first(),
                'approvedReviews' => Review::where('is_approved', true)->latest()->take(6)->get(),
            ];
        });
    }

    /**
     * Smart cache purge + instant warm-up so visitors NEVER hit a slow cold start.
     */
    public function clearAndWarmAll(): array
    {
        $this->clearStorefrontData();

        $viewsCleared = false;
        $optimized = false;

        try {
            Artisan::call('view:clear');
            $viewsCleared = true;

            if (app()->isProduction()) {
                Artisan::call('config:cache');
                Artisan::call('route:cache');
                $optimized = true;
            }
        } catch (\Throwable $e) {
            Log::warning('StoreCacheService artisan warm warning: ' . $e->getMessage());
        }

        $this->warmStorefrontData();

        // Hint Hostinger LiteSpeed web server to purge any edge cache cleanly
        if (! headers_sent()) {
            header('X-LiteSpeed-Purge: *');
        }

        return [
            'ok' => true,
            'views_cleared' => $viewsCleared,
            'optimized' => $optimized,
            'message' => $optimized
                ? 'Cache boutique & vues vidés, puis Laravel + données réchauffés instantanément (LiteSpeed purgé).'
                : 'Cache boutique & vues vidés, puis données vitrine réchauffées instantanément.',
        ];
    }
}
