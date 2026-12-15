<?php

namespace App\Providers;

use App\Models\Collection;
use App\Models\Color;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Services\StoreCacheService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        // Automatically bust storefront cache whenever catalog or CMS content changes in Filament
        $clearStorefrontCache = static function (): void {
            app(StoreCacheService::class)->clearStorefrontData();
        };

        foreach ([Product::class, ProductVariant::class, Collection::class, Color::class, HomepageSection::class, Review::class] as $modelClass) {
            $modelClass::saved($clearStorefrontCache);
            $modelClass::deleted($clearStorefrontCache);
        }
    }
}
