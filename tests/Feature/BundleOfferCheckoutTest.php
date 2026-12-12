<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BundleOfferCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_duo_offer_discount_is_enforced_server_side_on_direct_cod_order(): void
    {
        $collection = Collection::create(['slug' => 'classic', 'name_fr' => 'Classic', 'name_ar' => 'كلاسيك', 'is_active' => true]);
        $color = Color::create(['name_fr' => 'Taupe', 'name_ar' => 'رمادي', 'hex_code' => '#B6A18D', 'sort_order' => 1]);
        $product = Product::create([
            'collection_id' => $collection->id,
            'slug' => 'duo-test-bag',
            'name_fr' => 'Le Cabas Duo',
            'name_ar' => 'حقيبة ديو',
            'description_fr' => 'Cabas sculptural',
            'description_ar' => 'حقيبة فاخرة',
            'price' => 1000,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'color_id' => $color->id,
            'sku' => 'DUO-01',
            'stock_quantity' => 10,
            'is_active' => true,
        ]);
        ShippingZone::create([
            'city_name' => 'Casablanca',
            'aliases' => 'casa',
            'fee' => 0,
            'estimated_days' => '24h',
            'is_default' => true,
            'is_active' => true,
        ]);

        // 2 pieces -> subtotal 2000, -10% duo discount = 200, free shipping = 0, total = 1800
        $res = $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Salma Bennani',
            'customer_phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => 'Maarif, Casablanca',
            'direct_variant_id' => $variant->id,
            'direct_quantity' => 2,
        ]);

        $res->assertOk()->assertJson([
            'ok' => true,
            'total' => 1800.0,
        ]);

        $order = Order::firstOrFail();
        $this->assertEquals(2000.0, (float) $order->subtotal);
        $this->assertEquals(200.0, (float) $order->discount_amount);
        $this->assertEquals('OFFRE-DUO', $order->discount_code);
        $this->assertEquals(1800.0, (float) $order->total);
    }
}
