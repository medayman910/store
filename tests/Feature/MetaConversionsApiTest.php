<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetaConversionsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_capi_purchase_sends_hashed_advanced_matching_fbc_fbp_and_matching_event_id(): void
    {
        Http::fake(['https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200)]);

        StoreSetting::setValue('meta_pixel_enabled', '1', 'pixels');
        StoreSetting::setValue('meta_pixel_id', '1852066435938259', 'pixels');
        StoreSetting::setValue('meta_capi_enabled', '1', 'pixels');
        StoreSetting::setValue('meta_capi_access_token', 'CAPI_SECRET_TOKEN', 'pixels');
        StoreSetting::setValue('meta_capi_test_event_code', 'TEST46036', 'pixels');

        $collection = Collection::create(['slug' => 'classic', 'name_fr' => 'Classic', 'name_ar' => 'كلاسيك', 'is_active' => true]);
        $color = Color::create(['name_fr' => 'Taupe', 'name_ar' => 'رمادي', 'hex_code' => '#B6A18D', 'sort_order' => 1]);
        $product = Product::create([
            'collection_id' => $collection->id,
            'slug' => 'capi-bag',
            'name_fr' => 'Le Cabas Wave',
            'name_ar' => 'حقيبة',
            'description_fr' => 'Desc',
            'description_ar' => 'وصف',
            'price' => 1390,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'color_id' => $color->id,
            'sku' => 'WAV-01',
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

        $res = $this->withCredentials()->withUnencryptedCookies([
            '_fbc' => 'fb.1.1797336000000.IwAR_TEST_CLICK_ID',
            '_fbp' => 'fb.1.1797336000000.987654321',
        ])->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Salma Bennani',
            'customer_phone' => '0645248916',
            'city' => 'Casablanca',
            'address' => 'Maarif, Casablanca',
            'direct_variant_id' => $variant->id,
            'direct_quantity' => 1,
        ]);

        $res->assertOk();
        $ref = $res->json('reference');

        Http::assertSent(function ($request) use ($ref) {
            if (! str_contains($request->url(), '1852066435938259/events')) {
                return false;
            }
            $body = $request->data();
            $ev = $body['data'][0] ?? [];
            $ud = $ev['user_data'] ?? [];

            return ($body['test_event_code'] ?? null) === 'TEST46036'
                && ($ev['event_name'] ?? null) === 'Purchase'
                && ($ev['event_id'] ?? null) === "purchase_{$ref}"
                && ($ud['fbc'] ?? null) === 'fb.1.1797336000000.IwAR_TEST_CLICK_ID'
                && ($ud['fbp'] ?? null) === 'fb.1.1797336000000.987654321'
                && ($ud['ph'][0] ?? null) === hash('sha256', '212645248916')
                && ($ud['fn'][0] ?? null) === hash('sha256', 'salma')
                && ($ud['ln'][0] ?? null) === hash('sha256', 'bennani')
                && ($ud['ct'][0] ?? null) === hash('sha256', 'casablanca')
                && ($ud['country'][0] ?? null) === hash('sha256', 'ma');
        });

        // Order confirmation page must also emit browser Advanced Matching & exact same eventID
        $this->get("/commande/{$ref}")
            ->assertOk()
            ->assertSee("purchase_{$ref}")
            ->assertSee('212645248916');
    }
}
