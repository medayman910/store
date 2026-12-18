<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('homepage_sections')) {
            $now = now();

            DB::table('homepage_sections')->updateOrInsert(
                ['key' => 'announcement'],
                [
                    'title' => 'Barre d’annonces (Top Banner)',
                    'sort_order' => 1,
                    'is_active' => true,
                    'content' => json_encode([
                        'messages_fr' => [
                            'A D R I N · GRAND TOURING',
                            'Sculpted for Movement.',
                            'DESIGN · CHARACTER · CRAFTSMANSHIP',
                            'Designed & Crafted in Morocco',
                            'Livraison Maroc · Paiement à la livraison',
                        ],
                        'messages_ar' => [
                            'A D R I N · GRAND TOURING',
                            'منحوتة للحركة',
                            'DESIGN · CHARACTER · CRAFTSMANSHIP',
                            'صُممت وصُنعت في المغرب',
                            'التوصيل لجميع مدن المغرب · الدفع عند الاستلام',
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            DB::table('homepage_sections')->updateOrInsert(
                ['key' => 'hero_slides'],
                [
                    'title' => 'Hero Cinématique (Slides)',
                    'sort_order' => 2,
                    'is_active' => true,
                    'content' => json_encode([
                        'title_fr' => 'Sculpted',
                        'italic_fr' => 'for Movement.',
                        'lead_fr' => 'Bagagerie de déplacement et de voyage court, dessinée et façonnée au Maroc selon une grammaire formelle inspirée du Grand Tourisme.',
                        'cta_fr' => 'Découvrir la collection',
                        'title_ar' => 'منحوتة',
                        'italic_ar' => 'للحركة.',
                        'lead_ar' => 'حقائب للتنقل والسفر القصير، مصممة ومصنوعة في المغرب بلغة تصميمية مستوحاة من عالم السيارات الفاخرة.',
                        'cta_ar' => 'اكتشف التشكيلة',
                        'slides' => [
                            ['image' => 'images/adrin/adrin-hero.jpg', 'alt' => 'ADRIN Grand Touring — Sculpted for Movement'],
                            ['image' => 'images/adrin/adrin-pillow.jpg', 'alt' => 'ADRIN Grand Touring — Design & Character'],
                            ['image' => 'images/adrin/adrin-wave.jpg', 'alt' => 'ADRIN Grand Touring — Designed & Crafted in Morocco'],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            DB::table('homepage_sections')->updateOrInsert(
                ['key' => 'atelier'],
                [
                    'title' => 'Notre Atelier & Savoir-faire',
                    'sort_order' => 3,
                    'is_active' => true,
                    'content' => json_encode([
                        'title_fr' => 'Précision de ligne.',
                        'italic_fr' => 'Designed & Crafted in Morocco.',
                        'body_fr' => 'Chaque pièce ADRIN est pensée comme une carrosserie de voyage : volume structuré qui conserve sa ligne en mouvement, matières techniques au toucher mat et finitions brossées façonnées dans notre atelier au Maroc.',
                        'title_ar' => 'دقة التصميم الهندسي.',
                        'italic_ar' => 'صُممت وصُنعت في المغرب.',
                        'body_ar' => 'كل حقيبة من ADRIN تُصمّم كجسم معماري متوازن للحركة: هيكل يحافظ على ثباته، خامات عالية التحمل بملمس مطفي، وتشطيبات معدنية مصقولة داخل مشغلنا بالمغرب.',
                    ], JSON_UNESCAPED_UNICODE),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        if (Schema::hasTable('store_settings')) {
            $now = now();
            DB::table('store_settings')->updateOrInsert(
                ['key' => 'seo_title'],
                [
                    'group' => 'seo',
                    'value' => 'ADRIN — GRAND TOURING · Sculpted for Movement. | Designed & Crafted in Morocco',
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
            DB::table('store_settings')->updateOrInsert(
                ['key' => 'seo_description'],
                [
                    'group' => 'seo',
                    'value' => 'ADRIN GRAND TOURING — Maison marocaine de bagagerie de déplacement et de voyage court, inspirée du design automobile de luxe. Livraison partout au Maroc.',
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        Cache::forget('adrin_home_payload');
        Cache::forget('adrin_store_settings');
    }

    public function down(): void
    {
        // Non-destructive brand copy update
    }
};
