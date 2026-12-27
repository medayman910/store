<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\User;
use App\Services\StoreCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LifestyleLookbookTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleProduct(string $slug = 'sculpt-gt', string $name = '01 · SCULPT GT', float $price = 1690): Product
    {
        $collection = Collection::firstOrCreate(
            ['slug' => 'signature'],
            [
                'name_fr' => 'Signature',
                'name_ar' => 'Signature',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        return Product::firstOrCreate(
            ['slug' => $slug],
            [
                'collection_id' => $collection->id,
                'name_fr' => $name,
                'name_ar' => $name,
                'price' => $price,
                'primary_image' => 'images/adrin/gt-01-sculpt-gt.jpg',
                'description_fr' => 'Sac structuré ADRIN.',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );
    }

    public function test_admin_can_access_lifestyle_lookbook_manager_page(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get('/admin/lifestyle-lookbook-manager');

        $response->assertOk();
        $response->assertSee('Lookbook Lifestyle');
    }

    public function test_homepage_renders_streamlined_lifestyle_and_dna_and_respects_admin_looks(): void
    {
        $product = $this->createSampleProduct();

        HomepageSection::create([
            'key' => 'lifestyle_looks',
            'title' => 'Lookbook Lifestyle (Accueil)',
            'is_active' => true,
            'sort_order' => 30,
            'content' => [
                'eyebrow' => 'LOOKBOOK / 01',
                'heading' => 'WORN IN MOTION.',
                'items' => [
                    [
                        'image' => 'lifestyle/custom-look-1.jpg',
                        'product_id' => $product->id,
                        'caption' => 'CASABLANCA · CITY',
                        'is_active' => true,
                    ],
                ],
            ],
        ]);

        app(StoreCacheService::class)->clearStorefrontData();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('id="lifestyle"', false);
        $response->assertSee('id="materials"', false);
        $response->assertSee('id="atelier"', false);
        $response->assertSee('CASABLANCA · CITY');
        $response->assertSee('storage/lifestyle/custom-look-1.jpg', false);
        $response->assertSee(route('product.show', $product->slug), false);
        $response->assertDontSee('id="two-worlds"', false);
        $response->assertDontSee('id="graphic-expression"', false);
        $response->assertDontSee('id="in-motion"', false);
        $response->assertDontSee('id="manifesto"', false);
    }

    public function test_disabling_lifestyle_section_hides_it_from_homepage(): void
    {
        $this->createSampleProduct();

        HomepageSection::create([
            'key' => 'lifestyle_looks',
            'title' => 'Lookbook Lifestyle (Accueil)',
            'is_active' => false,
            'sort_order' => 30,
            'content' => ['items' => []],
        ]);

        app(StoreCacheService::class)->clearStorefrontData();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('id="lifestyle"', false);
        $response->assertSee('id="materials"', false);
    }
}
