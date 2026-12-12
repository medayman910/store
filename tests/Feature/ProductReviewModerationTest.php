<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_review_requires_admin_approval_before_appearing_on_pdp(): void
    {
        $collection = Collection::create([
            'slug' => 'classic',
            'name_fr' => 'Classic',
            'name_ar' => 'كلاسيك',
            'is_active' => true,
        ]);

        $product = Product::create([
            'collection_id' => $collection->id,
            'slug' => 'classic-test-bag',
            'name_fr' => 'Le Cabas Test',
            'name_ar' => 'حقيبة تجربة',
            'description_fr' => 'Cabas structuré façonné au Maroc.',
            'description_ar' => 'حقيبة فاخرة مشغولة في المغرب.',
            'price' => 1490,
            'is_active' => true,
        ]);

        // Submit public review -> saved as pending (is_approved = false)
        $res = $this->postJson("/api/store/products/{$product->slug}/reviews", [
            'customer_name' => 'Kenza El Fassi',
            'city' => 'Casablanca',
            'rating' => 5,
            'comment' => 'Qualité exceptionnelle et finitions irréprochables.',
        ]);

        $res->assertCreated()->assertJson(['ok' => true]);

        $review = Review::firstOrFail();
        $this->assertFalse($review->is_approved);

        // Must NOT appear publicly before approval
        $this->get("/produit/{$product->slug}")
            ->assertOk()
            ->assertDontSee('Qualité exceptionnelle et finitions irréprochables.');

        // Approve review -> MUST appear publicly on PDP
        $review->update(['is_approved' => true]);

        $this->get("/produit/{$product->slug}")
            ->assertOk()
            ->assertSee('Qualité exceptionnelle et finitions irréprochables.')
            ->assertSee('Kenza El Fassi');
    }
}
