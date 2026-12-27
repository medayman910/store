<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StoreCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class StorePerformanceAndCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_excludes_unused_alpine_cdn_and_uses_non_blocking_fonts(): void
    {
        $res = $this->get('/');

        $res->assertOk()
            ->assertDontSee('alpinejs', false)
            ->assertSee('media="print" onload="this.media=\'all\'"', false);
    }

    public function test_pdp_cache_populates_and_auto_invalidates_on_product_update(): void
    {
        $collection = Collection::create(['slug' => 'classic', 'name_fr' => 'Classic', 'name_ar' => 'كلاسيك', 'is_active' => true]);
        $color = Color::create(['name_fr' => 'Noir', 'name_ar' => 'أسود', 'hex_code' => '#0A0A0A', 'sort_order' => 1]);
        $product = Product::create([
            'collection_id' => $collection->id,
            'slug' => 'cache-test-bag',
            'name_fr' => 'Sac Cache Initial',
            'name_ar' => 'حقيبة',
            'description_fr' => 'Desc',
            'description_ar' => 'وصف',
            'price' => 1290,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'color_id' => $color->id,
            'sku' => 'CAC-01',
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        // First visit populates PDP cache
        $this->get('/produit/cache-test-bag')
            ->assertOk()
            ->assertSee('Sac Cache Initial');
        $this->assertTrue(Cache::has(StoreCacheService::pdpKey('cache-test-bag')));

        // Updating product automatically busts PDP cache via AppServiceProvider
        $product->update(['name_fr' => 'Sac Cache Modifié']);
        $this->assertFalse(Cache::has(StoreCacheService::pdpKey('cache-test-bag')));

        // Next visit sees updated name immediately
        $this->get('/produit/cache-test-bag')
            ->assertOk()
            ->assertSee('Sac Cache Modifié');
    }

    public function test_clear_and_warm_all_leaves_storefront_caches_warm(): void
    {
        $res = app(StoreCacheService::class)->clearAndWarmAll();

        $this->assertTrue($res['ok']);
        $this->assertTrue(Cache::has(StoreCacheService::KEY_HOME));
        $this->assertTrue(Cache::has(StoreCacheService::KEY_COLLECTIONS));
        $this->assertTrue(Cache::has(StoreCacheService::KEY_COLORS));
    }

    public function test_csrf_refresh_endpoint_returns_uncached_token_and_html_disables_litespeed_cache(): void
    {
        $this->get('/api/store/csrf')
            ->assertOk()
            ->assertJsonStructure(['token'])
            ->assertHeader('X-LiteSpeed-Cache-Control', 'no-cache');

        $this->get('/')
            ->assertOk()
            ->assertHeader('X-LiteSpeed-Cache-Control', 'no-cache');
    }
}
