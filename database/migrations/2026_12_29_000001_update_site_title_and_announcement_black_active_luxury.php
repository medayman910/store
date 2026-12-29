<?php

use App\Models\HomepageSection;
use App\Models\StoreSetting;
use App\Services\StoreCacheService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('store_settings')) {
            StoreSetting::updateOrCreate(
                ['key' => 'seo_title'],
                [
                    'group' => 'seo',
                    'value' => 'ADRIN — Black Active Luxury | Sacs & Bagagerie Maroc',
                ]
            );

            StoreSetting::updateOrCreate(
                ['key' => 'seo_description'],
                [
                    'group' => 'seo',
                    'value' => 'ADRIN — Maison marocaine de sacs contemporains. Black Active Luxury : Fashion, Function, Freedom. Livraison partout au Maroc, paiement à la livraison.',
                ]
            );
        }

        if (Schema::hasTable('homepage_sections')) {
            $announcement = HomepageSection::where('key', 'announcement')->first();
            if ($announcement) {
                $announcement->update([
                    'content' => [
                        'messages_fr' => [
                            'ADRIN · BLACK ACTIVE LUXURY',
                            'FASHION · FUNCTION · FREEDOM',
                            'DESIGNED & CRAFTED IN MOROCCO',
                            'LIVRAISON MAROC · PAIEMENT À LA LIVRAISON',
                        ],
                        'messages_ar' => [
                            'ADRIN · BLACK ACTIVE LUXURY',
                            'FASHION · FUNCTION · FREEDOM',
                            'صُممت وصُنعت في المغرب',
                            'التوصيل لجميع مدن المغرب · الدفع عند الاستلام',
                        ],
                    ],
                ]);
            }
        }

        try {
            app(StoreCacheService::class)->clearStorefrontData();
        } catch (\Throwable) {
            // Safe during fresh install
        }
    }

    public function down(): void
    {
        // Non-destructive metadata migration
    }
};
