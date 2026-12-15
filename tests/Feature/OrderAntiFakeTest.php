<?php

namespace Tests\Feature;

use App\Models\BlacklistedEntry;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAntiFakeTest extends TestCase
{
    use RefreshDatabase;

    protected ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $collection = Collection::create(['slug' => 'classic', 'name_fr' => 'Classic', 'name_ar' => 'كلاسيك', 'is_active' => true]);
        $color = Color::create(['name_fr' => 'Taupe', 'name_ar' => 'رمادي', 'hex_code' => '#B6A18D', 'sort_order' => 1]);
        $product = Product::create([
            'collection_id' => $collection->id,
            'slug' => 'test-anti-fake',
            'name_fr' => 'Le Cabas Test',
            'name_ar' => 'حقيبة',
            'description_fr' => 'Desc',
            'description_ar' => 'وصف',
            'price' => 1490,
            'is_active' => true,
        ]);
        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'color_id' => $color->id,
            'sku' => 'AF-01',
            'stock_quantity' => 20,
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
    }

    public function test_blacklisted_phone_is_blocked_and_attempt_counter_increments(): void
    {
        $entry = BlacklistedEntry::create([
            'type' => 'phone',
            'value' => '212655443322',
            'reason' => '3 retours répétés',
            'is_active' => true,
        ]);

        $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Client Bloqué',
            'customer_phone' => '0655443322',
            'city' => 'Casablanca',
            'address' => 'Maarif, Casablanca',
            'direct_variant_id' => $this->variant->id,
            'direct_quantity' => 1,
        ])->assertStatus(422);

        $this->assertSame(1, $entry->fresh()->blocked_attempts);
        $this->assertSame(0, Order::count());
    }

    public function test_bogus_repeated_digits_and_duplicate_orders_within_10_minutes_are_blocked(): void
    {
        // Bogus repeated digits -> 422
        $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Fake User',
            'customer_phone' => '0600000000',
            'city' => 'Casablanca',
            'address' => 'Rue 1, Casablanca',
            'direct_variant_id' => $this->variant->id,
            'direct_quantity' => 1,
        ])->assertStatus(422);

        // First valid order -> 200
        $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Salma Bennani',
            'customer_phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => 'Boulevard Zerktouni, Casablanca',
            'direct_variant_id' => $this->variant->id,
            'direct_quantity' => 1,
        ])->assertOk();

        // Immediate duplicate from same phone -> 422
        $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Salma Bennani',
            'customer_phone' => '+212612345678',
            'city' => 'Casablanca',
            'address' => 'Boulevard Zerktouni, Casablanca',
            'direct_variant_id' => $this->variant->id,
            'direct_quantity' => 1,
        ])->assertStatus(422);

        $this->assertSame(1, Order::count());
    }

    public function test_repeat_refuser_is_flagged_high_risk_automatically(): void
    {
        // Seed 2 past returned orders (> 10 min ago so anti-duplicate does not block)
        foreach (['ADR-OLD-1', 'ADR-OLD-2'] as $ref) {
            $old = Order::create([
                'reference' => $ref,
                'customer_name' => 'Refuseur',
                'customer_phone' => '0677889900',
                'city' => 'Rabat',
                'address' => 'Agdal, Rabat',
                'status' => 'retournee',
                'commercial_status' => 'confirmed',
                'logistics_status' => 'returned',
                'subtotal' => 1490,
                'shipping_fee' => 0,
                'discount_amount' => 0,
                'total' => 1490,
                'total_cost' => 350,
            ]);
            Order::whereKey($old->id)->update(['created_at' => now()->subDays(5)]);
        }

        // New order with short address from same phone -> high risk
        $res = $this->postJson('/api/store/checkout/cod', [
            'customer_name' => 'Refuseur',
            'customer_phone' => '0677889900',
            'city' => 'Rabat',
            'address' => 'Agdal',
            'direct_variant_id' => $this->variant->id,
            'direct_quantity' => 1,
        ]);

        $res->assertOk();
        $newOrder = Order::where('reference', $res->json('reference'))->firstOrFail();
        $this->assertSame('high', $newOrder->risk_level);
        $this->assertGreaterThanOrEqual(60, $newOrder->risk_score);
        $this->assertNotEmpty($newOrder->risk_flags);
    }
}
