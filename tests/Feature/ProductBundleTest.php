<?php

namespace Tests\Feature;

use App\Models\AbandonedCheckout;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\StoreCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBundleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_packs_and_offres_duo_resource(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get('/admin/product-bundles');

        $response->assertOk();
        $response->assertSee('Packs &amp; Offres Duo', false);
    }

    public function test_bundle_displays_on_included_or_targeted_pdps_with_exact_final_price_and_savings(): void
    {
        $sculpt = Product::where('slug', 'sculpt-gt')->firstOrFail(); // 1690 MAD
        $aero = Product::where('slug', 'aero')->firstOrFail();        // 1590 MAD
        $heritage = Product::where('slug', 'heritage')->firstOrFail();

        $bundle = ProductBundle::create([
            'name_fr' => 'Duo Signature & Motion',
            'badge_fr' => 'PACK DUO',
            'bundle_price' => 2900,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $bundle->products()->attach([
            $sculpt->id => ['sort_order' => 1],
            $aero->id => ['sort_order' => 2],
        ]);
        app(StoreCacheService::class)->clearStorefrontData();

        // Auto-displayed on included product pages
        $resSculpt = $this->get(route('product.show', $sculpt->slug));
        $resSculpt->assertOk();
        $resSculpt->assertSee('id="pdpBundles"', false);
        $resSculpt->assertSee('Duo Signature &amp; Motion', false);
        $resSculpt->assertSee('2 900 MAD');
        $resSculpt->assertSee('380 MAD');

        // Not displayed on unrelated product when no explicit target includes it
        $resHeritage = $this->get(route('product.show', $heritage->slug));
        $resHeritage->assertOk();
        $resHeritage->assertDontSee('id="pdpBundles"', false);

        // Explicit targetProducts overrides auto display
        $bundle->targetProducts()->sync([$heritage->id]);
        app(StoreCacheService::class)->clearStorefrontData();

        $this->get(route('product.show', $heritage->slug))
            ->assertOk()
            ->assertSee('Duo Signature &amp; Motion', false);

        $this->get(route('product.show', $sculpt->slug))
            ->assertOk()
            ->assertDontSee('Duo Signature &amp; Motion', false);
    }

    public function test_one_click_pack_cod_checkout_calculates_server_discount_decrements_stock_and_blocks_tampering(): void
    {
        ShippingZone::updateOrCreate(
            ['city_name' => 'Casablanca'],
            ['fee' => 0, 'estimated_days' => '24h', 'is_active' => true]
        );

        $sculpt = Product::with('variants')->where('slug', 'sculpt-gt')->firstOrFail();
        $aero = Product::with('variants')->where('slug', 'aero')->firstOrFail();
        $v1 = $sculpt->variants->first();
        $v2 = $aero->variants->first();
        $stock1Before = $v1->stock_quantity;
        $stock2Before = $v2->stock_quantity;

        $bundle = ProductBundle::create([
            'name_fr' => 'Duo Signature & Motion',
            'bundle_price' => 2900,
            'is_active' => true,
        ]);
        $bundle->products()->attach([$sculpt->id, $aero->id]);

        // Tampered request (same variant twice / missing second product) must fail with 422
        $tampered = $this->postJson(route('checkout.cod'), [
            'customer_name' => 'Salma Test',
            'customer_phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => 'Maarif, Casablanca',
            'bundle_id' => $bundle->id,
            'bundle_variant_ids' => [$v1->id, $v1->id],
        ]);
        $tampered->assertStatus(422);

        // Abandoned draft saves both items and pack discount
        $draftRes = $this->postJson(route('checkout.draft'), [
            'customer_name' => 'Salma Test',
            'customer_phone' => '0612345678',
            'city' => 'Casablanca',
            'bundle_id' => $bundle->id,
            'bundle_variant_ids' => [$v1->id, $v2->id],
        ]);
        $draftRes->assertOk()->assertJson(['saved' => true]);
        $draft = AbandonedCheckout::latest('id')->first();
        $this->assertNotNull($draft);
        $this->assertCount(2, $draft->items_json);
        $this->assertEquals(2900.0, (float) $draft->estimated_total);

        // Valid one-click Pack COD order
        $res = $this->postJson(route('checkout.cod'), [
            'customer_name' => 'Salma Test',
            'customer_phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => 'Maarif, Casablanca',
            'bundle_id' => $bundle->id,
            'bundle_variant_ids' => [$v1->id, $v2->id],
        ]);

        $res->assertOk()->assertJson(['ok' => true, 'total' => 2900.0]);

        $order = Order::with('items')->latest('id')->firstOrFail();
        $this->assertEquals(3280.0, (float) $order->subtotal);
        $this->assertEquals(380.0, (float) $order->discount_amount);
        $this->assertEquals('PACK-' . $bundle->id, $order->discount_code);
        $this->assertEquals(2900.0, (float) $order->total);
        $this->assertCount(2, $order->items);
        $this->assertEquals($stock1Before - 1, $v1->fresh()->stock_quantity);
        $this->assertEquals($stock2Before - 1, $v2->fresh()->stock_quantity);
    }
}
