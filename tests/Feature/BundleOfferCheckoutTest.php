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

    public function test_duo_offer_only_applies_and_displays_when_enabled_by_admin_on_product(): void
    {
        $collection = Collection::create(['slug' => 'classic', 'name_fr' => 'Classic', 'name_ar' => 'كلاسيك', 'is_active' => true]);
        $color = Color::create(['name_fr' => 'Taupe', 'name_ar' => 'رمادي', 'hex_code' => '#B6A18D', 'sort_order' => 1]);
        ShippingZone::create([
            'city_name' => 'Casablanca',
            'aliases' => 'casa',
            'fee' => 0,
            'estimated_days' => '24h',
            'is_default' => true,
            'is_active' => true,
        ]);

        // 1. Product WITHOUT Duo Offer (default false)
        $noOfferProduct = Product::create([
            'collection_id' => $collection->id,
            'slug' => 'no-offer-bag',
            'name_fr' => 'Le Cabas Standard',
            'name_ar' => 'حقيبة عادية',
            'description_fr' => 'Cabas sans offre',
            'description_ar' => 'حقيبة بدون عرض',
            'price' => 1000,
            'is_active' => true,
            'duo_offer_enabled' => false,
        ]);
        $noOfferVariant = ProductVariant::create([
            'product_id' => $noOfferProduct->id,
            'color_id' => $color->id,
            'sku' => 'STD-01',
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        // Must NOT show Duo Offer on PDP
        $this->get('/produit/no-offer-bag')
            ->assertOk()
            ->assertDontSee('Offre Duo');

        // Ordering 2 pieces must NOT get a discount
        $resNoOffer = $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Nadia Test',
            'customer_phone' => '0622334455',
            'city' => 'Casablanca',
            'address' => 'Anfa, Casablanca',
            'direct_variant_id' => $noOfferVariant->id,
            'direct_quantity' => 2,
        ]);
        $resNoOffer->assertOk()->assertJson(['ok' => true, 'total' => 2000.0]);
        $order1 = Order::where('reference', $resNoOffer->json('reference'))->firstOrFail();
        $this->assertEquals(0.0, (float) $order1->discount_amount);
        $this->assertNull($order1->discount_code);

        // 2. Product WITH Admin-Enabled Duo Offer (2+ pieces, 15% off)
        $offerProduct = Product::create([
            'collection_id' => $collection->id,
            'slug' => 'duo-test-bag',
            'name_fr' => 'Le Cabas Duo',
            'name_ar' => 'حقيبة ديو',
            'description_fr' => 'Cabas sculptural',
            'description_ar' => 'حقيبة فاخرة',
            'price' => 1000,
            'is_active' => true,
            'duo_offer_enabled' => true,
            'duo_offer_min_qty' => 2,
            'duo_offer_percent' => 15,
        ]);
        $offerVariant = ProductVariant::create([
            'product_id' => $offerProduct->id,
            'color_id' => $color->id,
            'sku' => 'DUO-01',
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        // MUST show Duo Offer on PDP
        $this->get('/produit/duo-test-bag')
            ->assertOk()
            ->assertSee('Offre Duo');

        // Ordering 2 pieces MUST get exact 15% discount (300 MAD off -> 1700 MAD)
        $resOffer = $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Salma Bennani',
            'customer_phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => 'Maarif, Casablanca',
            'direct_variant_id' => $offerVariant->id,
            'direct_quantity' => 2,
        ]);
        $resOffer->assertOk()->assertJson(['ok' => true, 'total' => 1700.0]);
        $order2 = Order::where('reference', $resOffer->json('reference'))->firstOrFail();
        $this->assertEquals(2000.0, (float) $order2->subtotal);
        $this->assertEquals(300.0, (float) $order2->discount_amount);
        $this->assertEquals('OFFRE-DUO', $order2->discount_code);
        $this->assertEquals(1700.0, (float) $order2->total);
    }
}
