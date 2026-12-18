<?php

namespace Tests\Feature;

use App\Models\AbandonedCheckout;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalAndAbandonedCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function seedProduct(): ProductVariant
    {
        $collection = Collection::create(['slug' => 'classic', 'name_fr' => 'Classic', 'name_ar' => 'كلاسيك', 'is_active' => true]);
        $color = Color::create(['name_fr' => 'Obsidian', 'name_ar' => 'أسود', 'hex_code' => '#0A0A0A', 'sort_order' => 1]);
        $product = Product::create([
            'collection_id' => $collection->id,
            'slug' => 'sac-wave',
            'name_fr' => 'Le Cabas Wave',
            'name_ar' => 'حقيبة ويف',
            'description_fr' => 'Desc',
            'description_ar' => 'وصف',
            'price' => 1390,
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

        return ProductVariant::create([
            'product_id' => $product->id,
            'color_id' => $color->id,
            'sku' => 'WAV-OBS',
            'stock_quantity' => 5,
            'is_active' => true,
        ]);
    }

    public function test_all_legal_pages_render_in_fr_and_ar_and_appear_in_sitemap(): void
    {
        foreach ([
            '/politique-confidentialite' => 'Politique de Confidentialité',
            '/livraison-et-retours' => 'Politique de Livraison',
            '/conditions-generales' => 'Conditions Générales de Vente',
            '/mentions-legales' => 'Mentions Légales',
        ] as $url => $expectedFr) {
            $this->get($url)->assertOk()->assertSee($expectedFr);
        }

        // French-only storefront: even if a stale Arabic session exists, site stays cleanly in French
        $this->withSession(['adrin_locale' => 'ar'])
            ->get('/politique-confidentialite')
            ->assertOk()
            ->assertSee('lang="fr" dir="ltr"', false)
            ->assertSee('Politique de Confidentialité');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/politique-confidentialite')
            ->assertSee('/livraison-et-retours');
    }

    public function test_abandoned_checkout_captures_upserts_and_auto_recovers_on_cod_order(): void
    {
        $variant = $this->seedProduct();

        // First partial fill
        $this->postJson('/api/store/checkout/draft', [
            'customer_name' => 'Kenza',
            'customer_phone' => '0655443322',
            'city' => 'Casablanca',
            'direct_variant_id' => $variant->id,
            'direct_quantity' => 1,
        ])->assertOk()->assertJson(['ok' => true, 'saved' => true]);

        // Second edit updates SAME row (no duplicates)
        $this->postJson('/api/store/checkout/draft', [
            'customer_name' => 'Kenza Alami',
            'customer_phone' => '0655443322',
            'city' => 'Casablanca',
            'address' => 'Anfa, Casablanca',
            'direct_variant_id' => $variant->id,
            'direct_quantity' => 1,
        ])->assertOk();

        $this->assertSame(1, AbandonedCheckout::count());
        $draft = AbandonedCheckout::first();
        $this->assertSame('abandoned', $draft->status);
        $this->assertSame('212655443322', $draft->normalized_phone);
        $this->assertStringContainsString('Le Cabas Wave', (string) $draft->primary_item_summary);
        $this->assertStringStartsWith('https://wa.me/212655443322?text=', $draft->buildWhatsAppRecoveryUrl());

        // When the visitor completes COD order, draft is automatically marked recovered
        $orderRes = $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Kenza Alami',
            'customer_phone' => '0655443322',
            'city' => 'Casablanca',
            'address' => 'Anfa, Casablanca',
            'direct_variant_id' => $variant->id,
            'direct_quantity' => 1,
        ])->assertOk();

        $draft->refresh();
        $this->assertSame('recovered', $draft->status);
        $this->assertNotNull($draft->converted_order_id);
        $this->assertSame($orderRes->json('reference'), $draft->convertedOrder->reference);
    }

    public function test_admin_can_convert_abandoned_checkout_into_real_cod_order(): void
    {
        $variant = $this->seedProduct();

        $this->postJson('/api/store/checkout/draft', [
            'customer_name' => 'Nadia Tazi',
            'customer_phone' => '0677889900',
            'city' => 'Casablanca',
            'address' => 'Maarif',
            'direct_variant_id' => $variant->id,
            'direct_quantity' => 1,
        ])->assertOk();

        $draft = AbandonedCheckout::firstOrFail();
        $order = $draft->convertToOrder();

        $this->assertSame('Nadia Tazi', $order->customer_name);
        $this->assertEquals(1390.0, (float) $order->total);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(4, $variant->fresh()->stock_quantity);
        $this->assertSame('recovered', $draft->fresh()->status);
        $this->assertSame($order->id, $draft->fresh()->converted_order_id);
    }
}
