<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\Color;
use App\Models\DiscountCode;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AdrinSeeder extends Seeder
{
    public function run(): void
    {
        // Admin User for Filament Dashboard
        User::updateOrCreate(
            ['email' => 'admin@adrin.ma'],
            [
                'name' => 'ADRIN Atelier Admin',
                'password' => Hash::make('Adrin@2026!'),
                'email_verified_at' => now(),
            ]
        );

        // Cleanly replace legacy products & collections with Grand Touring Collection 001
        $newSlugs = ['sculpt-gt', 'grand-tourer', 'aero', 'vector', 'heritage', 'turismo'];
        $newCollectionSlugs = ['signature', 'motion', 'craft'];

        Product::whereNotIn('slug', $newSlugs)->delete();
        Collection::whereNotIn('slug', $newCollectionSlugs)->delete();

        // Official Grand Touring Collection 001 Palette
        $colors = [
            'obsidian' => Color::updateOrCreate(['name_fr' => 'Obsidian Black'], ['name_ar' => 'Obsidian Black', 'hex_code' => '#141517', 'sort_order' => 1]),
            'graphite' => Color::updateOrCreate(['name_fr' => 'Graphite Grey'], ['name_ar' => 'Graphite Grey', 'hex_code' => '#4C5057', 'sort_order' => 2]),
            'titanium' => Color::updateOrCreate(['name_fr' => 'Titanium Grey'], ['name_ar' => 'Titanium Grey', 'hex_code' => '#8F949A', 'sort_order' => 3]),
            'espresso' => Color::updateOrCreate(['name_fr' => 'Espresso Brown'], ['name_ar' => 'Espresso Brown', 'hex_code' => '#4E3324', 'sort_order' => 4]),
            'sand' => Color::updateOrCreate(['name_fr' => 'Sand Ivory'], ['name_ar' => 'Sand Ivory', 'hex_code' => '#DCCAB3', 'sort_order' => 5]),
        ];

        // Grand Touring Collection 001 Editions
        $collections = [
            'signature' => Collection::updateOrCreate(['slug' => 'signature'], [
                'name_fr' => 'Signature & Executive',
                'name_ar' => 'Signature & Executive',
                'description_fr' => 'L’expression fondatrice de la Collection 001 — lignes sculpturales et présence maîtrisée.',
                'description_ar' => 'Signature & Executive',
                'banner_image' => 'images/adrin/gt-01-sculpt-gt.jpg',
                'sort_order' => 1,
                'is_active' => true,
            ]),
            'motion' => Collection::updateOrCreate(['slug' => 'motion'], [
                'name_fr' => 'Motion & Technical',
                'name_ar' => 'Motion & Technical',
                'description_fr' => 'Lignes aérodynamiques tendues et textures perforées conçues pour le mouvement.',
                'description_ar' => 'Motion & Technical',
                'banner_image' => 'images/adrin/gt-03-aero.jpg',
                'sort_order' => 2,
                'is_active' => true,
            ]),
            'craft' => Collection::updateOrCreate(['slug' => 'craft'], [
                'name_fr' => 'Craft & Ribbed',
                'name_ar' => 'Craft & Ribbed',
                'description_fr' => 'Sellerie Grand Tourisme surpiquée, nervures sculpturales et finitions d’atelier.',
                'description_ar' => 'Craft & Ribbed',
                'banner_image' => 'images/adrin/gt-05-heritage.jpg',
                'sort_order' => 3,
                'is_active' => true,
            ]),
        ];

        // 6 Flagship Models — ADRIN GRAND TOURING COLLECTION 001 (Controlled Luxury)
        $catalog = [
            [
                'slug' => 'sculpt-gt',
                'collection' => 'signature',
                'name_fr' => '01 · SCULPT GT',
                'subtitle_fr' => 'Signature Edition — Structure Monocoque V4.1',
                'description_fr' => 'Pièce manifeste de la Grand Touring Collection 001. Le SCULPT GT associe un châssis Obsidian Black à une façade sculptée Sand Ivory soulignée d’un passepoil champagne, offrant une tenue architecturale irréprochable pour vos déplacements Business & Travel.',
                'story_fr' => 'Dessiné selon les lignes tendues d’un capot de Grand Tourisme, SCULPT GT incarne le luxe maîtrisé : un contraste bicolore immédiatement identifiable, sans ostentation.',
                'price' => 1690,
                'cost_price' => 700,
                'dimensions_fr' => '42 × 29 × 16 cm · Format Cabine & Business · Structure Monocoque V4.1',
                'materials_fr' => 'Revêtement technique grain fin Obsidian Black & Sand Ivory, relief Puffy Sculptural haute résilience, quincaillerie brossée.',
                'interior_fr' => 'Organisation Intelligente : compartiment rembourré ordinateur 15", poche zippée sécurisée, poches accessoires & passeport.',
                'functional_details_fr' => 'Double zip intégral haute fluidité, poignées roulées ergonomiques, porte-étiquette ADRIN gravé, bandoulière voyage amovible.',
                'care_fr' => 'Nettoyer délicatement avec un chiffon microfibre doux légèrement humide. Ranger dans son pochon ADRIN.',
                'primary_image' => 'images/adrin/gt-01-sculpt-gt.jpg',
                'secondary_image' => 'images/adrin/gt-collection-001.jpg',
                'gallery_images' => ['images/adrin/gt-01-sculpt-gt.jpg', 'images/adrin/gt-collection-001.jpg', 'images/adrin/gt-02-grand-tourer.jpg'],
                'is_featured' => true,
                'is_new' => true,
                'sort_order' => 1,
                'variants' => [
                    ['sand', 'ADR-GT01-SND', 12, 'images/adrin/gt-01-sculpt-gt.jpg'],
                    ['obsidian', 'ADR-GT01-OBS', 8, 'images/adrin/gt-02-grand-tourer.jpg'],
                ],
            ],
            [
                'slug' => 'grand-tourer',
                'collection' => 'signature',
                'name_fr' => '02 · GRAND TOURER',
                'subtitle_fr' => 'Executive Edition — Full Obsidian Stealth',
                'description_fr' => 'L’expression la plus sobre et statutaire de la ligne. Entièrement habillé d’Obsidian Black avec nervures sculpturales ton sur ton et signature métallique A brossée, le GRAND TOURER accompagne les rendez-vous exécutifs comme les départs 48h.',
                'story_fr' => 'Pensé pour ceux qui privilégient la précision silencieuse : une silhouette monolithique dont le relief capte la lumière à chaque mouvement.',
                'price' => 1750,
                'cost_price' => 720,
                'dimensions_fr' => '42 × 29 × 16 cm · Format Cabine & Business · Structure Monocoque V4.1',
                'materials_fr' => 'Matière technique mate Obsidian Black haute tenue, matelassage Puffy Sculptural calibré, finitions métalliques canon brossé.',
                'interior_fr' => 'Organisation Intelligente : housse ordinateur 15", poche documents zippée, emplacements chargeurs et effets personnels.',
                'functional_details_fr' => 'Fermeture double curseur intégrale, poignées structurées confort longue tenue, étiquette signature ADRIN, base renforcée.',
                'care_fr' => 'Essuyer avec un chiffon sec ou légèrement humide après usage. Conserver à l’abri de l’humidité directe.',
                'primary_image' => 'images/adrin/gt-02-grand-tourer.jpg',
                'secondary_image' => 'images/adrin/gt-collection-001.jpg',
                'gallery_images' => ['images/adrin/gt-02-grand-tourer.jpg', 'images/adrin/gt-collection-001.jpg', 'images/adrin/gt-01-sculpt-gt.jpg'],
                'is_featured' => true,
                'is_new' => true,
                'sort_order' => 2,
                'variants' => [
                    ['obsidian', 'ADR-GT02-OBS', 14, 'images/adrin/gt-02-grand-tourer.jpg'],
                    ['graphite', 'ADR-GT02-GRP', 6, 'images/adrin/gt-03-aero.jpg'],
                ],
            ],
            [
                'slug' => 'aero',
                'collection' => 'motion',
                'name_fr' => '03 · AERO',
                'subtitle_fr' => 'Motion Edition — Lignes Aérodynamiques',
                'description_fr' => 'Conçu autour de lignes obliques fuyantes qui évoquent l’écoulement de l’air sur une carrosserie GT. Sa teinte Graphite Grey rehaussée d’arêtes Obsidian Black en fait un compagnon résolument contemporain pour les trajets rapides.',
                'story_fr' => 'Chaque diagonale du modèle AERO est surpiquée au millimètre pour traduire la sensation de vitesse maîtrisée dans un objet de voyage raffiné.',
                'price' => 1590,
                'cost_price' => 660,
                'dimensions_fr' => '42 × 29 × 16 cm · Format Cabine & Business · Structure Monocoque V4.1',
                'materials_fr' => 'Revêtement Graphite Grey grain satiné & empiècements Obsidian Black, surpiqûres contrastées de précision.',
                'interior_fr' => 'Organisation Intelligente : compartiment laptop 15", séparateur central souple, poche zippée sécurisée.',
                'functional_details_fr' => 'Structure autoportante anti-affaissement, zip latéral grand accès, poignées ergonomiques + bandoulière amovible.',
                'care_fr' => 'Nettoyer avec un chiffon microfibre doux. Ranger dans son pochon de protection ADRIN.',
                'primary_image' => 'images/adrin/gt-03-aero.jpg',
                'secondary_image' => 'images/adrin/gt-collection-001.jpg',
                'gallery_images' => ['images/adrin/gt-03-aero.jpg', 'images/adrin/gt-collection-001.jpg', 'images/adrin/gt-06-turismo.jpg'],
                'is_featured' => true,
                'is_new' => true,
                'sort_order' => 3,
                'variants' => [
                    ['graphite', 'ADR-GT03-GRP', 11, 'images/adrin/gt-03-aero.jpg'],
                    ['obsidian', 'ADR-GT03-OBS', 7, 'images/adrin/gt-02-grand-tourer.jpg'],
                ],
            ],
            [
                'slug' => 'vector',
                'collection' => 'motion',
                'name_fr' => '04 · VECTOR',
                'subtitle_fr' => 'Technical Edition — Empiècements Perforés',
                'description_fr' => 'Alliant flancs micro-perforés Obsidian Black et noyau architectural Graphite & Titanium Grey, le VECTOR puise directement dans les codes des habitacles sport-luxe pour un caractère technique affirmé.',
                'story_fr' => 'La micro-perforation maîtrisée apporte profondeur visuelle, légèreté et caractère tactile unique sans jamais tomber dans le registre sportif.',
                'price' => 1690,
                'cost_price' => 700,
                'dimensions_fr' => '42 × 29 × 16 cm · Format Cabine & Business · Structure Monocoque V4.1',
                'materials_fr' => 'Matière technique micro-perforée Obsidian Black & panneau central texturé Graphite Grey, liserés métallisés.',
                'interior_fr' => 'Organisation Intelligente : compartiment rembourré 15", poches tech & câbles, mousqueton clés intégré.',
                'functional_details_fr' => 'Zip intégral haute résistance, poignées renforcées double piqûre, porte-étiquette ADRIN, bandoulière réglable.',
                'care_fr' => 'Dépoussiérer délicatement avec une brosse souple ou un chiffon microfibre sec.',
                'primary_image' => 'images/adrin/gt-04-vector.jpg',
                'secondary_image' => 'images/adrin/gt-collection-001.jpg',
                'gallery_images' => ['images/adrin/gt-04-vector.jpg', 'images/adrin/gt-collection-001.jpg', 'images/adrin/gt-03-aero.jpg'],
                'is_featured' => true,
                'is_new' => true,
                'sort_order' => 4,
                'variants' => [
                    ['obsidian', 'ADR-GT04-OBS', 10, 'images/adrin/gt-04-vector.jpg'],
                    ['titanium', 'ADR-GT04-TIT', 8, 'images/adrin/gt-06-turismo.jpg'],
                ],
            ],
            [
                'slug' => 'heritage',
                'collection' => 'craft',
                'name_fr' => '05 · HERITAGE',
                'subtitle_fr' => 'Craft Edition — Sellerie Matelassée Losange',
                'description_fr' => 'Un hommage contemporain à la grande sellerie Grand Tourisme. Habillé d’un profond Espresso Brown à matelassage losange central et passepoil doré pâle, le HERITAGE conjugue chaleur artisanale et rigueur architecturale.',
                'story_fr' => 'Chaque losange du panneau central est piqué à vitesse lente dans notre atelier marocain pour obtenir un bombé parfait et durable.',
                'price' => 1790,
                'cost_price' => 740,
                'dimensions_fr' => '42 × 29 × 16 cm · Format Cabine & Business · Structure Monocoque V4.1',
                'materials_fr' => 'Matière grain fin Espresso Brown, panneau central matelassage losange Puffy Sculptural, passepoils champagne.',
                'interior_fr' => 'Organisation Intelligente : compartiment ordinateur 15", poche zippée sécurisée, doublure intérieure soignée.',
                'functional_details_fr' => 'Poignées assorties Espresso Brown, double zip haute finition, étiquette ADRIN embossée, fond protecteur.',
                'care_fr' => 'Nettoyer avec un chiffon doux non abrasif. Ranger dans son pochon d’origine ADRIN.',
                'primary_image' => 'images/adrin/gt-05-heritage.jpg',
                'secondary_image' => 'images/adrin/gt-collection-001.jpg',
                'gallery_images' => ['images/adrin/gt-05-heritage.jpg', 'images/adrin/gt-collection-001.jpg', 'images/adrin/gt-01-sculpt-gt.jpg'],
                'is_featured' => true,
                'is_new' => true,
                'sort_order' => 5,
                'variants' => [
                    ['espresso', 'ADR-GT05-ESP', 12, 'images/adrin/gt-05-heritage.jpg'],
                    ['obsidian', 'ADR-GT05-OBS', 6, 'images/adrin/gt-02-grand-tourer.jpg'],
                ],
            ],
            [
                'slug' => 'turismo',
                'collection' => 'craft',
                'name_fr' => '06 · TURISMO',
                'subtitle_fr' => 'Ribbed Edition — Nervures Verticales Titanium',
                'description_fr' => 'Défini par ses nervures verticales sculptées en Titanium Grey encadrées de flancs Graphite Grey, le TURISMO affirme une géométrie pure et lumineuse pensée pour les escapades 48h et les déplacements d’affaires.',
                'story_fr' => 'Inspiré des sièges baquets nervurés des coupés Grand Tourisme, TURISMO associe confort visuel et structure indéformable.',
                'price' => 1650,
                'cost_price' => 680,
                'dimensions_fr' => '42 × 29 × 16 cm · Format Cabine & Business · Structure Monocoque V4.1',
                'materials_fr' => 'Panneau nervuré Titanium Grey & flancs Graphite Grey, finitions métalliques satinées, structure monocoque.',
                'interior_fr' => 'Organisation Intelligente : compartiment laptop 15", double poche intérieure, espace cabine 24–48h.',
                'functional_details_fr' => 'Ouverture large à double curseur, poignées confort Obsidian Black, étiquette signature ADRIN, bandoulière voyage.',
                'care_fr' => 'Essuyer avec un chiffon microfibre doux légèrement humide. Conserver dans son pochon ADRIN.',
                'primary_image' => 'images/adrin/gt-06-turismo.jpg',
                'secondary_image' => 'images/adrin/gt-collection-001.jpg',
                'gallery_images' => ['images/adrin/gt-06-turismo.jpg', 'images/adrin/gt-collection-001.jpg', 'images/adrin/gt-04-vector.jpg'],
                'is_featured' => true,
                'is_new' => true,
                'sort_order' => 6,
                'variants' => [
                    ['titanium', 'ADR-GT06-TIT', 11, 'images/adrin/gt-06-turismo.jpg'],
                    ['graphite', 'ADR-GT06-GRP', 9, 'images/adrin/gt-03-aero.jpg'],
                ],
            ],
        ];

        foreach ($catalog as $item) {
            $product = Product::updateOrCreate(['slug' => $item['slug']], [
                'collection_id' => $collections[$item['collection']]->id,
                'name_fr' => $item['name_fr'],
                'name_ar' => $item['name_fr'],
                'subtitle_fr' => $item['subtitle_fr'],
                'subtitle_ar' => $item['subtitle_fr'],
                'description_fr' => $item['description_fr'],
                'description_ar' => $item['description_fr'],
                'story_fr' => $item['story_fr'],
                'story_ar' => $item['story_fr'],
                'price' => $item['price'],
                'cost_price' => $item['cost_price'],
                'dimensions_fr' => $item['dimensions_fr'],
                'dimensions_ar' => $item['dimensions_fr'],
                'materials_fr' => $item['materials_fr'],
                'materials_ar' => $item['materials_fr'],
                'interior_fr' => $item['interior_fr'],
                'interior_ar' => $item['interior_fr'],
                'functional_details_fr' => $item['functional_details_fr'],
                'functional_details_ar' => $item['functional_details_fr'],
                'care_fr' => $item['care_fr'],
                'care_ar' => $item['care_fr'],
                'primary_image' => $item['primary_image'],
                'secondary_image' => $item['secondary_image'],
                'gallery_images' => $item['gallery_images'],
                'is_featured' => $item['is_featured'],
                'is_new' => $item['is_new'],
                'is_active' => true,
                'sort_order' => $item['sort_order'],
            ]);

            foreach ($item['variants'] as [$colorKey, $sku, $qty, $varImg]) {
                ProductVariant::updateOrCreate(
                    ['sku' => $sku],
                    [
                        'product_id' => $product->id,
                        'color_id' => $colors[$colorKey]->id,
                        'stock_quantity' => $qty,
                        'variant_image' => $varImg,
                        'is_active' => true,
                    ]
                );
            }
        }

        // Moroccan Shipping Zones
        ShippingZone::updateOrCreate(['city_name' => 'Casablanca'], [
            'aliases' => 'casa,الدار البيضاء,البيضاء,bouskoura,dar bouazza,mohammedia',
            'fee' => 25,
            'estimated_days' => '24h',
            'is_default' => false,
            'is_active' => true,
        ]);
        ShippingZone::updateOrCreate(['city_name' => 'Autres villes (Maroc)'], [
            'aliases' => 'rabat,marrakech,tanger,fes,agadir,meknes,oujda,kenitra,tetouan',
            'fee' => 35,
            'estimated_days' => '24–72h',
            'is_default' => true,
            'is_active' => true,
        ]);

        // Sample Discount Code
        DiscountCode::updateOrCreate(['code' => 'ADRIN10'], [
            'type' => 'percent',
            'value' => 10,
            'min_order_amount' => 1000,
            'is_active' => true,
        ]);

        // Editable Homepage Page Builder Blocks
        HomepageSection::updateOrCreate(['key' => 'announcement'], [
            'title' => 'Barre d’annonces (Top Banner)',
            'sort_order' => 1,
            'is_active' => true,
            'content' => [
                'messages_fr' => [
                    'A D R I N · GRAND TOURING COLLECTION 001',
                    'Sculpted for Movement.',
                    'DESIGN · CHARACTER · CRAFTSMANSHIP',
                    'Designed & Crafted in Morocco',
                    'Livraison Maroc · Paiement à la livraison',
                ],
                'messages_ar' => [
                    'A D R I N · GRAND TOURING COLLECTION 001',
                    'Sculpted for Movement.',
                ],
            ],
        ]);

        HomepageSection::updateOrCreate(['key' => 'hero_slides'], [
            'title' => 'Hero Cinématique (Slides)',
            'sort_order' => 2,
            'is_active' => true,
            'content' => [
                'title_fr' => 'Sculpted',
                'italic_fr' => 'for Movement.',
                'lead_fr' => 'Bagagerie de déplacement et de voyage court, dessinée et façonnée au Maroc selon une grammaire formelle inspirée du Grand Tourisme.',
                'cta_fr' => 'Découvrir Collection 001',
                'title_ar' => 'Sculpted',
                'italic_ar' => 'for Movement.',
                'lead_ar' => 'Bagagerie de déplacement et de voyage court, dessinée et façonnée au Maroc.',
                'cta_ar' => 'Découvrir Collection 001',
                'slides' => [
                    ['image' => 'images/adrin/gt-collection-001.jpg', 'alt' => 'ADRIN Grand Touring Collection 001'],
                    ['image' => 'images/adrin/gt-02-grand-tourer.jpg', 'alt' => 'ADRIN 02 GRAND TOURER'],
                    ['image' => 'images/adrin/gt-05-heritage.jpg', 'alt' => 'ADRIN 05 HERITAGE'],
                ],
            ],
        ]);

        HomepageSection::updateOrCreate(['key' => 'atelier'], [
            'title' => 'Notre Atelier & Savoir-faire',
            'sort_order' => 3,
            'is_active' => true,
            'content' => [
                'title_fr' => 'Précision de ligne.',
                'italic_fr' => 'Designed & Crafted in Morocco.',
                'body_fr' => 'Structure Monocoque V4.1, volume Puffy Sculptural, organisation intelligente Business & Travel et finitions haut de gamme : chaque pièce de la Collection 001 est façonnée dans notre atelier au Maroc.',
                'title_ar' => 'Précision de ligne.',
                'italic_ar' => 'Designed & Crafted in Morocco.',
                'body_ar' => 'Structure Monocoque V4.1 et finitions haut de gamme façonnées au Maroc.',
            ],
        ]);

        // Store Settings (General, Pixels, Telegram, SEO, Policies)
        $settings = [
            ['store_name', 'general', 'ADRIN'],
            ['whatsapp_number', 'general', '212600000000'],
            ['instagram_url', 'general', 'https://instagram.com/adrin.maison'],
            ['meta_pixel_enabled', 'pixels', '0'],
            ['meta_pixel_id', 'pixels', ''],
            ['tiktok_pixel_enabled', 'pixels', '0'],
            ['tiktok_pixel_id', 'pixels', ''],
            ['telegram_enabled', 'notifications', '0'],
            ['telegram_bot_token', 'notifications', ''],
            ['telegram_chat_id', 'notifications', ''],
            ['seo_title', 'seo', 'ADRIN — GRAND TOURING COLLECTION 001 · Sculpted for Movement. | Designed & Crafted in Morocco'],
            ['seo_description', 'seo', 'ADRIN GRAND TOURING COLLECTION 001 — Controlled Luxury. Sacs de déplacement et de voyage court conçus au Maroc : SCULPT GT, GRAND TOURER, AERO, VECTOR, HERITAGE & TURISMO.'],
            ['policy_delivery', 'policies', 'Livraison partout au Maroc sous 24h à 72h ouvrées. Paiement en espèces à la réception.'],
            ['policy_returns', 'policies', 'Échange ou retour possible sous 7 jours après réception pour toute pièce non portée dans son pochon d’origine.'],
        ];

        foreach ($settings as [$k, $g, $v]) {
            StoreSetting::updateOrCreate(['key' => $k], ['group' => $g, 'value' => $v]);
        }

        Cache::flush();
    }
}
