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

        // Colors
        $colors = [
            'taupe' => Color::updateOrCreate(['name_fr' => 'Taupe'], ['name_ar' => 'رمادي دافئ', 'hex_code' => '#B6A18D', 'sort_order' => 1]),
            'espresso' => Color::updateOrCreate(['name_fr' => 'Espresso'], ['name_ar' => 'إسبريسو', 'hex_code' => '#30231F', 'sort_order' => 2]),
            'charcoal' => Color::updateOrCreate(['name_fr' => 'Noir Charbon'], ['name_ar' => 'أسود فحمي', 'hex_code' => '#20201E', 'sort_order' => 3]),
            'sand' => Color::updateOrCreate(['name_fr' => 'Sable'], ['name_ar' => 'رملي', 'hex_code' => '#D8C8B7', 'sort_order' => 4]),
            'ivory' => Color::updateOrCreate(['name_fr' => 'Ivoire'], ['name_ar' => 'عاجي', 'hex_code' => '#F5F0E8', 'sort_order' => 5]),
        ];

        // Collections
        $collections = [
            'classic' => Collection::updateOrCreate(['slug' => 'classic'], [
                'name_fr' => 'Classic',
                'name_ar' => 'كلاسيك',
                'description_fr' => 'Matelassage horizontal sculptural et lignes pures.',
                'description_ar' => 'تبطين أفقي نحتي وخطوط نقية.',
                'banner_image' => 'images/adrin/adrin-classic.jpg',
                'sort_order' => 1,
                'is_active' => true,
            ]),
            'wave' => Collection::updateOrCreate(['slug' => 'wave'], [
                'name_fr' => 'Wave',
                'name_ar' => 'ويف',
                'description_fr' => 'Matelassage courbé organique inspiré du mouvement.',
                'description_ar' => 'تبطين منحني عضوي مستلهم من الانسيابية.',
                'banner_image' => 'images/adrin/adrin-wave.jpg',
                'sort_order' => 2,
                'is_active' => true,
            ]),
            'pillow' => Collection::updateOrCreate(['slug' => 'pillow'], [
                'name_fr' => 'Pillow',
                'name_ar' => 'بيلو',
                'description_fr' => 'Grands volumes géométriques rembourrés.',
                'description_ar' => 'أحجام هندسية ناعمة ومبطنة.',
                'banner_image' => 'images/adrin/adrin-pillow.jpg',
                'sort_order' => 3,
                'is_active' => true,
            ]),
            'sculpt' => Collection::updateOrCreate(['slug' => 'sculpt'], [
                'name_fr' => 'Sculpt',
                'name_ar' => 'سكالبت',
                'description_fr' => 'Plis architecturaux et surfaces minimalistes.',
                'description_ar' => 'طيات معمارية وأسطح مبطنة هادئة.',
                'banner_image' => 'images/adrin/adrin-sculpt.jpg',
                'sort_order' => 4,
                'is_active' => true,
            ]),
        ];

        // Founding 4 Products
        $p1 = Product::updateOrCreate(['slug' => 'classic-puffy-tote'], [
            'collection_id' => $collections['classic']->id,
            'name_fr' => 'Le Cabas Classic',
            'name_ar' => 'حقيبة كلاسيك توت',
            'subtitle_fr' => 'Matelassage horizontal sculptural',
            'subtitle_ar' => 'تبطين أفقي نحتي',
            'description_fr' => 'L’expression fondatrice d’ADRIN. Un cabas matelassé aux lignes horizontales rythmées, conçu pour conserver sa tenue architecturale tout en offrant un toucher souple et aérien.',
            'description_ar' => 'التعبير التأسيسي لدار ADRIN. حقيبة توت مبطنة بخطوط أفقية متوازنة تحافظ على ثباتها الهندسي مع ملمس ناعم وخفيف.',
            'story_fr' => 'Chaque ligne du modèle Classic est calibrée dans notre atelier marocain afin d’équilibrer le gonflant du volume et la netteté du profil.',
            'story_ar' => 'يُعاير كل خط في تصميم كلاسيك داخل مشغلنا المغربي لتحقيق التوازن المثالي بين امتلاء الحجم ونقاء الشكل.',
            'price' => 1490,
            'cost_price' => 620,
            'dimensions_fr' => '38 × 28 × 14 cm · Poids : 640 g',
            'dimensions_ar' => '38 × 28 × 14 سم · الوزن: 640 غ',
            'materials_fr' => 'Matière technique souple effet cuir grainé mat, rembourrage haute résilience, doublure sergé coton sable.',
            'materials_ar' => 'خامة فاخرة مرنة بملمس جلد محبب مطفي، تبطين عالي المرونة، وبطانة قطنية بلون الرمل.',
            'interior_fr' => 'Compartiment matelassé ordinateur 14", poche zippée sécurisée, deux poches plaquées.',
            'interior_ar' => 'قسم مبطن للحاسوب 14 بوصة، جيب بسحاب آمن، وجيبان داخليان للهاتف والمفاتيح.',
            'functional_details_fr' => 'Fermeture zippée intégrale, anses ergonomiques rembourrées, pieds de protection champagne brossé.',
            'functional_details_ar' => 'إغلاق كامل بسحاب معدني، مقابض مبطنة مريحة، وقواعد حماية معدنية بلون الشامبين.',
            'care_fr' => 'Nettoyer avec un chiffon doux humide. Ranger dans son pochon ADRIN.',
            'care_ar' => 'يُمسح بقطعة قماش ناعمة رطبة ويُحفظ داخل كيس ADRIN القماشي.',
            'primary_image' => 'images/adrin/adrin-classic.jpg',
            'secondary_image' => 'images/adrin/adrin-hero.jpg',
            'gallery_images' => ['images/adrin/adrin-classic.jpg', 'images/adrin/adrin-hero.jpg', 'images/adrin/adrin-atelier.jpg'],
            'is_featured' => true,
            'is_new' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $p2 = Product::updateOrCreate(['slug' => 'wave-soft-tote'], [
            'collection_id' => $collections['wave']->id,
            'name_fr' => 'Le Cabas Wave',
            'name_ar' => 'حقيبة ويف الناعمة',
            'subtitle_fr' => 'Matelassage courbé organique',
            'subtitle_ar' => 'تبطين منحني عضوي',
            'description_fr' => 'Inspiré par le mouvement fluide des courbes, le cabas Wave adoucit l’architecture du sac quotidien par des surpiqûres ondoyantes.',
            'description_ar' => 'مستلهمة من انسيابية الخطوط المنحنية، تمنحك حقيبة ويف حضوراً ناعماً وتنظيماً عملياً طوال اليوم.',
            'story_fr' => 'Les courbes du modèle Wave nécessitent un piquage manuel guidé à faible vitesse dans notre atelier.',
            'story_ar' => 'تتطلب منحنيات تصميم ويف خياطة يدوية دقيقة للحفاظ على انسيابية كل موجة.',
            'price' => 1390,
            'cost_price' => 580,
            'dimensions_fr' => '36 × 26 × 13 cm · Poids : 580 g',
            'dimensions_ar' => '36 × 26 × 13 سم · الوزن: 580 غ',
            'materials_fr' => 'Matière souple sélectionnée, mousse mémoire, bouclerie champagne mat.',
            'materials_ar' => 'خامة مرنة منتقاة، تبطين مريح، وإكسسوارات معدنية بلون الشامبين المطفي.',
            'interior_fr' => 'Grand volume principal zippé, poche intérieure zippée, mousqueton porte-clés.',
            'interior_ar' => 'مساحة داخلية واسعة بسحاب، جيب داخلي بسحاب، ومشبك للمفاتيح.',
            'functional_details_fr' => 'Bandoulière amovible réglable, fermeture zippée de sécurité.',
            'functional_details_ar' => 'حزام كتف قابل للإزالة والتعديل مع إغلاق آمن بسحاب.',
            'care_fr' => 'Éviter les sources de chaleur directe. Ranger dans son pochon.',
            'care_ar' => 'يُحفظ بعيداً عن الحرارة المباشرة داخل الكيس القماشي.',
            'primary_image' => 'images/adrin/adrin-wave.jpg',
            'secondary_image' => 'images/adrin/adrin-pillow.jpg',
            'gallery_images' => ['images/adrin/adrin-wave.jpg', 'images/adrin/adrin-pillow.jpg', 'images/adrin/adrin-hero.jpg'],
            'is_featured' => true,
            'is_new' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $p3 = Product::updateOrCreate(['slug' => 'pillow-volume-tote'], [
            'collection_id' => $collections['pillow']->id,
            'name_fr' => 'Le Cabas Pillow',
            'name_ar' => 'حقيبة بيلو الفاخرة',
            'subtitle_fr' => 'Grands volumes géométriques',
            'subtitle_ar' => 'أحجام هندسية ناعمة',
            'description_fr' => 'Des volumes généreux qui célèbrent la douceur tactile. Le cabas Pillow offre une grande capacité sans jamais paraître rigide.',
            'description_ar' => 'أحجام سخية تحتفي بالنعومة الملموسة، تمنحك سعة يومية رائعة دون أي قساوة في الشكل.',
            'story_fr' => 'Pensé comme un coussin architectural portable, Pillow explore le contraste entre base stable et souplesse.',
            'story_ar' => 'صُممت لتجمع بين ثبات القاعدة وانسيابية الجزء العلوي بأسلوب هادئ.',
            'price' => 1550,
            'cost_price' => 650,
            'dimensions_fr' => '40 × 30 × 15 cm · Poids : 690 g',
            'dimensions_ar' => '40 × 30 × 15 سم · الوزن: 690 غ',
            'materials_fr' => 'Suédine veloutée & empiècements structurés, doublure ton sur ton.',
            'materials_ar' => 'شامواه مخملي وتفاصيل جلدية مصقولة مع بطانة متناغمة.',
            'interior_fr' => 'Séparateur central souple, compartiment ordinateur 15", poche zippée.',
            'interior_ar' => 'فاصل داخلي مرن، مساحة للحاسوب 15 بوصة، وجيب آمن بسحاب.',
            'functional_details_fr' => 'Cordon architectural ou porté ouvert, base renforcée stable.',
            'functional_details_ar' => 'رباط سحب أنيق وقاعدة مقوّاة تحافظ على توازن الحقيبة.',
            'care_fr' => 'Brosser délicatement à sec. Protéger avec un spray incolore.',
            'care_ar' => 'يُنظف بفرشاة ناعمة جافة ويُحفظ في مكان جاف.',
            'primary_image' => 'images/adrin/adrin-pillow.jpg',
            'secondary_image' => 'images/adrin/adrin-classic.jpg',
            'gallery_images' => ['images/adrin/adrin-pillow.jpg', 'images/adrin/adrin-classic.jpg', 'images/adrin/adrin-sculpt.jpg'],
            'is_featured' => true,
            'is_new' => false,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $p4 = Product::updateOrCreate(['slug' => 'sculpt-fold-tote'], [
            'collection_id' => $collections['sculpt']->id,
            'name_fr' => 'Le Cabas Sculpt',
            'name_ar' => 'حقيبة سكالبت النحتية',
            'subtitle_fr' => 'Plis architecturaux & surface minimaliste',
            'subtitle_ar' => 'طيات معمارية وبساطة فاخرة',
            'description_fr' => 'Une silhouette épurée définie par des plis latéraux sculptés et une surface matelassée continue.',
            'description_ar' => 'تصميم نقي يتميز بطيات جانبية منحوتة وسطح ناعم متصل يعكس البساطة المعاصرة.',
            'story_fr' => 'Sculpt est notre pièce la plus épurée : tout le travail réside dans le pli interne.',
            'story_ar' => 'سكالبت هي القطعة الأكثر نقاءً في مجموعتنا، حيث يتجلى الإتقان في الطيات الداخلية.',
            'price' => 1650,
            'cost_price' => 700,
            'dimensions_fr' => '34 × 25 × 12 cm · Poids : 560 g',
            'dimensions_ar' => '34 × 25 × 12 سم · الوزن: 560 غ',
            'materials_fr' => 'Matière satinée structurée et fermoir architectural laiton brossé champagne.',
            'materials_ar' => 'خامة ساتينية متماسكة مع قفل معماري مطلي بلون الشامبين.',
            'interior_fr' => 'Organisation en trois zones, porte-cartes intégré et poche zippée.',
            'interior_ar' => 'تنظيم داخلي ثلاثي مع حافظة بطاقات وجيب بسحاب.',
            'functional_details_fr' => 'Poignée supérieure sculptée, bandoulière amovible, fermoir sécurisé.',
            'functional_details_ar' => 'مقبض علوي منحوت، حزام كتف قابل للفصل، وقفل محكم.',
            'care_fr' => 'Essuyer avec un tissu microfibre sec après usage.',
            'care_ar' => 'تُمسح بقماش مايكروفايبر جاف بعد الاستخدام.',
            'primary_image' => 'images/adrin/adrin-sculpt.jpg',
            'secondary_image' => 'images/adrin/adrin-atelier.jpg',
            'gallery_images' => ['images/adrin/adrin-sculpt.jpg', 'images/adrin/adrin-atelier.jpg', 'images/adrin/adrin-hero.jpg'],
            'is_featured' => true,
            'is_new' => true,
            'is_active' => true,
            'sort_order' => 4,
        ]);

        // Product Variants & SKUs
        $variants = [
            [$p1, $colors['taupe'], 'ADR-CLS-TAU', 14],
            [$p1, $colors['espresso'], 'ADR-CLS-ESP', 10],
            [$p1, $colors['charcoal'], 'ADR-CLS-CHR', 8],
            [$p2, $colors['taupe'], 'ADR-WAV-TAU', 12],
            [$p2, $colors['sand'], 'ADR-WAV-SND', 9],
            [$p2, $colors['espresso'], 'ADR-WAV-ESP', 7],
            [$p3, $colors['sand'], 'ADR-PIL-SND', 11],
            [$p3, $colors['ivory'], 'ADR-PIL-IVR', 6],
            [$p3, $colors['espresso'], 'ADR-PIL-ESP', 5],
            [$p4, $colors['ivory'], 'ADR-SCP-IVR', 0],
            [$p4, $colors['sand'], 'ADR-SCP-SND', 0],
            [$p4, $colors['charcoal'], 'ADR-SCP-CHR', 0],
        ];

        foreach ($variants as [$prod, $col, $sku, $qty]) {
            ProductVariant::updateOrCreate(
                ['sku' => $sku],
                [
                    'product_id' => $prod->id,
                    'color_id' => $col->id,
                    'stock_quantity' => $qty,
                    'is_active' => true,
                ]
            );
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
            ],
        ]);

        HomepageSection::updateOrCreate(['key' => 'atelier'], [
            'title' => 'Notre Atelier & Savoir-faire',
            'sort_order' => 3,
            'is_active' => true,
            'content' => [
                'title_fr' => 'Précision de ligne.',
                'italic_fr' => 'Designed & Crafted in Morocco.',
                'body_fr' => 'Chaque pièce ADRIN est pensée comme une carrosserie de voyage : volume structuré qui conserve sa ligne en mouvement, matières techniques au toucher mat et finitions brossées façonnées dans notre atelier au Maroc.',
                'title_ar' => 'دقة التصميم الهندسي.',
                'italic_ar' => 'صُممت وصُنعت في المغرب.',
                'body_ar' => 'كل حقيبة من ADRIN تُصمّم كجسم معماري متوازن للحركة: هيكل يحافظ على ثباته، خامات عالية التحمل بملمس مطفي، وتشطيبات معدنية مصقولة داخل مشغلنا بالمغرب.',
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
            ['seo_title', 'seo', 'ADRIN — GRAND TOURING · Sculpted for Movement. | Designed & Crafted in Morocco'],
            ['seo_description', 'seo', 'ADRIN GRAND TOURING — Maison marocaine de bagagerie de déplacement et de voyage court, inspirée du design automobile de luxe. Livraison partout au Maroc.'],
            ['policy_delivery', 'policies', 'Livraison partout au Maroc sous 24h à 72h ouvrées. Paiement en espèces à la réception.'],
            ['policy_returns', 'policies', 'Échange ou retour possible sous 7 jours après réception pour toute pièce non portée dans son pochon d’origine.'],
        ];

        foreach ($settings as [$k, $g, $v]) {
            StoreSetting::updateOrCreate(['key' => $k], ['group' => $g, 'value' => $v]);
        }
    }
}
