@extends('layouts.storefront')

@section('content')
@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $storeSettings = \App\Models\StoreSetting::allAsMap();
    $rawMono = $storeSettings['brand_monogram'] ?? null;
    $heroMonogramUrl = filled($rawMono)
        ? (str_starts_with($rawMono, 'http') || str_starts_with($rawMono, '/') ? $rawMono : (str_starts_with($rawMono, 'images/') ? asset($rawMono) : asset('storage/' . ltrim($rawMono, '/'))))
        : asset('images/adrin/adrin-monogram.png');
    $slides = $hero['slides'] ?? [
        ['image' => 'images/adrin/adrin-hero.jpg', 'alt' => 'ADRIN Classic'],
        ['image' => 'images/adrin/adrin-pillow.jpg', 'alt' => 'ADRIN Pillow'],
        ['image' => 'images/adrin/adrin-wave.jpg', 'alt' => 'ADRIN Wave'],
    ];
    $heroTitle = $isRtl ? ($hero['title_ar'] ?? 'الأناقةُ') : ($hero['title_fr'] ?? 'L’élégance');
    $heroItalic = $isRtl ? ($hero['italic_ar'] ?? 'في الحجم.') : ($hero['italic_fr'] ?? 'en volume.');
    $heroLead = $isRtl ? ($hero['lead_ar'] ?? 'حقائب نحتية مصممة ومشغولة في المغرب.') : ($hero['lead_fr'] ?? 'Cabas sculpturaux imaginés et façonnés au Maroc.');
    $heroCta = $isRtl ? ($hero['cta_ar'] ?? 'اكتشفي التشكيلة') : ($hero['cta_fr'] ?? 'Découvrir la collection');
@endphp

<!-- Cinematic Animated Fashion Campaign Hero -->
@php
    $p0 = $products->get(0);
    $p1 = $products->get(1) ?? $p0;
    $p2 = $products->get(2) ?? $p0;

    $campaignSlides = [
        [
            'image' => asset('images/adrin/hero-motion-poster.jpg'),
            'motion_gif' => asset('images/adrin/hero-motion.gif'),
            'is_motion' => true,
            'obj_pos' => '50% 50%',
            'kicker_fr' => 'CAMPAGNE SIGNATURE · MAROC',
            'kicker_ar' => 'الحملة التأسيسية · المغرب',
            'title_fr' => $hero['title_fr'] ?? 'L’élégance',
            'italic_fr' => $hero['italic_fr'] ?? 'en volume.',
            'title_ar' => $hero['title_ar'] ?? 'الأناقةُ',
            'italic_ar' => $hero['italic_ar'] ?? 'في الحجم.',
            'lead_fr' => $hero['lead_fr'] ?? 'Cabas sculpturaux imaginés et façonnés au Maroc pour une allure libre et intemporelle.',
            'lead_ar' => $hero['lead_ar'] ?? 'حقائب نحتية مصممة ومشغولة في المغرب لإطلالة راقية وخالدة.',
            'chapter_fr' => 'Silhouette',
            'chapter_ar' => 'الإطلالة',
            'product' => $p0,
        ],
        [
            'image' => asset('images/adrin/hero-campaign-2.jpg'),
            'obj_pos' => '50% 45%',
            'kicker_fr' => 'MATIÈRES & SAVOIR-FAIRE',
            'kicker_ar' => 'الخامات والحرفية',
            'title_fr' => 'Le toucher',
            'italic_fr' => 'd’exception.',
            'title_ar' => 'لمسة جلدية',
            'italic_ar' => 'استثنائية.',
            'lead_fr' => 'Courbes souples, cuir travaillé et finitions champagne brossé pensés pour accompagner chaque instant.',
            'lead_ar' => 'منحنيات ناعمة، خامات متقنة وتشطيبات شامبين مطفية ترافقكِ في كل لحظة.',
            'chapter_fr' => 'Matière',
            'chapter_ar' => 'الخامة',
            'product' => $p1,
        ],
        [
            'image' => asset('images/adrin/hero-campaign-3.jpg'),
            'obj_pos' => '50% 18%',
            'kicker_fr' => 'MAISON MAROCAINE · VISION GLOBALE',
            'kicker_ar' => 'دار مغربية · رؤية عالمية',
            'title_fr' => 'Née au Maroc.',
            'italic_fr' => 'Pour le monde.',
            'title_ar' => 'من المغرب.',
            'italic_ar' => 'إلى العالمية.',
            'lead_fr' => 'Une maroquinerie indépendante qui réinvente les codes du luxe contemporain, de Casablanca à Paris.',
            'lead_ar' => 'علامة مغربية مستقلة تعيد صياغة الفخامة المعاصرة، من الدار البيضاء إلى العالم.',
            'chapter_fr' => 'Vision',
            'chapter_ar' => 'الرؤية',
            'product' => $p2,
        ],
    ];
@endphp

<section class="hero-campaign-cinema" id="hero" aria-label="Campagne ADRIN">
    <div class="hero-cinema-slides" id="heroCinemaSlides">
        @foreach($campaignSlides as $idx => $cs)
            @php
                $prod = $cs['product'];
                $slideKicker = $isRtl ? $cs['kicker_ar'] : $cs['kicker_fr'];
                $slideTitle = $isRtl ? $cs['title_ar'] : $cs['title_fr'];
                $slideItalic = $isRtl ? $cs['italic_ar'] : $cs['italic_fr'];
                $slideLead = $isRtl ? $cs['lead_ar'] : $cs['lead_fr'];
            @endphp
            <article class="hero-cinema-slide {{ $idx === 0 ? 'is-active' : '' }}" data-cinema-slide="{{ $idx }}" aria-hidden="{{ $idx === 0 ? 'false' : 'true' }}">
                <!-- Animated Campaign Model Layer (Instant 26KB Poster + Zero-LCP Deferred Motion) -->
                <div class="hero-cinema-media {{ ! empty($cs['is_motion']) ? 'is-motion-frame' : '' }}">
                    <img
                        src="{{ $cs['image'] }}"
                        alt="{{ $slideTitle }} {{ $slideItalic }}"
                        style="object-position: {{ $cs['obj_pos'] }};"
                        class="hero-model-img"
                        @if($idx === 0) fetchpriority="high" decoding="async" @else loading="lazy" decoding="async" @endif
                    />
                    @if(! empty($cs['motion_gif']))
                        <img
                            data-deferred-motion="{{ $cs['motion_gif'] }}"
                            alt=""
                            aria-hidden="true"
                            class="hero-motion-layer"
                            style="object-position: {{ $cs['obj_pos'] }};"
                        />
                    @endif
                    <div class="hero-cinema-scrim" aria-hidden="true"></div>
                </div>

                <!-- Animated Editorial Typography -->
                <div class="container hero-cinema-content">
                    <div class="hero-cinema-copy">
                        <div class="hero-kicker-wrap">
                            <span class="hero-gold-rule" aria-hidden="true"></span>
                            <span class="hero-cinema-kicker">{{ $slideKicker }}</span>
                        </div>

                        @if($idx === 0)
                            <h1 class="hero-cinema-title">
                                <span class="title-mask"><span class="title-line line-1">{{ $slideTitle }}</span></span>
                                <span class="title-mask"><em class="italic-serif title-line line-2">{{ $slideItalic }}</em></span>
                            </h1>
                        @else
                            <h2 class="hero-cinema-title">
                                <span class="title-mask"><span class="title-line line-1">{{ $slideTitle }}</span></span>
                                <span class="title-mask"><em class="italic-serif title-line line-2">{{ $slideItalic }}</em></span>
                            </h2>
                        @endif

                        <p class="hero-cinema-lead">{{ $slideLead }}</p>

                        <div class="hero-cinema-actions">
                            <a href="#signature" class="btn-editorial btn-ivory-solid">{{ $heroCta }}</a>
                            <a href="#notre-histoire" class="hero-ghost-link">
                                {{ $isRtl ? 'اكتشفي قصتنا' : 'Notre histoire' }}
                                <span aria-hidden="true">{{ $isRtl ? '←' : '→' }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <!-- Bottom Cinematic Chapter Progress Bar & Navigation -->
    <div class="hero-cinema-footer">
        <div class="container hero-cinema-controls">
            <div class="hero-chapter-tabs" role="tablist" aria-label="Chapitres de la campagne">
                @foreach($campaignSlides as $idx => $cs)
                    <button
                        type="button"
                        class="hero-chapter-btn {{ $idx === 0 ? 'is-active' : '' }}"
                        data-cinema-goto="{{ $idx }}"
                        role="tab"
                        aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                    >
                        <span class="chapter-head">
                            <span class="chapter-num">0{{ $idx + 1 }}</span>
                            <span class="chapter-label">{{ $isRtl ? $cs['chapter_ar'] : $cs['chapter_fr'] }}</span>
                        </span>
                        <span class="chapter-bar"><span class="chapter-fill"></span></span>
                    </button>
                @endforeach
            </div>

            <div class="hero-arrow-group">
                <button type="button" class="hero-nav-circle" id="heroPrevBtn" aria-label="{{ $isRtl ? 'السابق' : 'Précédent' }}">
                    {{ $isRtl ? '→' : '←' }}
                </button>
                <button type="button" class="hero-nav-circle" id="heroNextBtn" aria-label="{{ $isRtl ? 'التالي' : 'Suivant' }}">
                    {{ $isRtl ? '←' : '→' }}
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Immediate Signature Collection -->
<section class="signature-section section-ivory" id="signature">
    <div class="container">
        <div class="editorial-head-row reveal-block">
            <div>
                <span class="section-index">01 / {{ $isRtl ? 'المجموعة التأسيسية' : 'COLLECTION FONDATRICE' }}</span>
                <h2 class="editorial-h2">{{ $isRtl ? 'المجموعة التأسيسية' : 'La Collection Signature' }}</h2>
            </div>

            <div class="signature-quick-tabs" id="homeQuickTabs">
                <button type="button" class="q-tab active" data-home-line="all">{{ $isRtl ? 'الكل' : 'Toutes' }}</button>
                @foreach($collections as $col)
                    <button type="button" class="q-tab" data-home-line="{{ $col->slug }}">{{ $col->getName($locale) }}</button>
                @endforeach
            </div>

            <a href="{{ route('collection.index') }}" class="link-underlined">{{ $isRtl ? 'عرض الكل' : 'Tout voir' }}</a>
        </div>

        <div class="signature-grid" id="homeSignatureGrid">
            @foreach($products as $product)
                @include('storefront._product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
</section>

<!-- Band 2: Atelier & Craftsmanship (Obsidian Dark Showcase) -->
<section class="compact-atelier-band section-espresso" id="atelier">
    <div class="container compact-atelier-grid reveal-block">
        <div>
            <span class="section-index light">02 / {{ $isRtl ? 'مشغلنا في المغرب' : 'ATELIER & SAVOIR-FAIRE' }}</span>
            <h2 class="editorial-h2 light">
                <span>{{ $isRtl ? ($atelier['title_ar'] ?? 'مُتخيّلة بعناية.') : ($atelier['title_fr'] ?? 'Imaginé avec intention.') }}</span><br />
                <em class="italic-serif">{{ $isRtl ? ($atelier['italic_ar'] ?? 'ومشغولة في المغرب.') : ($atelier['italic_fr'] ?? 'Façonné au Maroc.') }}</em>
            </h2>
            <p class="editorial-body light">
                {{ $isRtl ? ($atelier['body_ar'] ?? 'تبطين هندسي متقن، خامات مرنة، ولمسات شامبين مطفية داخل مشغلنا بالمغرب.') : ($atelier['body_fr'] ?? 'Matelassage architectural, mousse haute résilience et finitions champagne brossé : chaque création ADRIN est façonnée dans notre atelier marocain.') }}
            </p>
            <div class="atelier-mini-grid">
                <div><strong>01 · Matelassage</strong><span>{{ $isRtl ? 'حجم ناعم متوازن بدقة.' : 'Volume souple calibré au millimètre.' }}</span></div>
                <div><strong>02 · Ergonomie</strong><span>{{ $isRtl ? 'مقابض مبطنة وسحاب آمن.' : 'Anses rembourrées & zip intégral.' }}</span></div>
                <div><strong>03 · Finitions</strong><span>{{ $isRtl ? 'إكسسوارات شامبين وبطانة قطنية.' : 'Bouclerie champagne & doublure coton.' }}</span></div>
                <div><strong>04 · Contrôle</strong><span>{{ $isRtl ? 'فحص فردي لكل قطعة.' : 'Inspection individuelle avant pochon.' }}</span></div>
            </div>
        </div>

        <div class="atelier-mosaic">
            <div class="mosaic-large">
                <img src="{{ asset('images/adrin/adrin-atelier.jpg') }}" alt="Atelier ADRIN" class="espresso-grade parallax-img" loading="lazy" decoding="async" />
            </div>
            <div class="mosaic-side">
                <img src="{{ asset('images/adrin/adrin-hero.jpg') }}" alt="ADRIN Volume" loading="lazy" decoding="async" />
                <img src="{{ asset('images/adrin/adrin-classic.jpg') }}" alt="ADRIN Handles" loading="lazy" decoding="async" />
            </div>
        </div>
    </div>
</section>

<!-- Compact Band 2: Notre Histoire (Une marque marocaine à ambition internationale) + Shop the Look -->
<section class="story-global-section section-sand" id="notre-histoire">
    <div class="container">
        <div class="story-global-grid reveal-block">
            <div class="story-global-media">
                <img src="{{ asset('images/adrin/adrin-hero.jpg') }}" alt="{{ $isRtl ? 'قصة دار ADRIN المغربية' : 'Notre Histoire — ADRIN Maroc' }}" class="parallax-img" />
                <div class="story-origin-tag">
                    <span>{{ $isRtl ? 'المغرب ← العالم' : 'MAROC → MONDE' }}</span>
                    <strong>ATELIER ADRIN</strong>
                </div>
            </div>

            <div class="story-global-copy">
                <span class="section-index">03 / {{ $isRtl ? 'قصتنا' : 'NOTRE HISTOIRE' }}</span>
                <h2 class="editorial-h2">
                    @if($isRtl)
                        <span>علامة مغربية،</span> <em class="italic-serif">تسعى إلى العالمية.</em>
                    @else
                        <span>Née au Maroc.</span> <em class="italic-serif">Pensée pour le monde.</em>
                    @endif
                </h2>
                <p class="editorial-body">
                    @if($isRtl)
                        وُلدت ADRIN من قناعة راسخة بأن الإبداع والحِرفية المغربية تستحق مكانتها بين أرقى دور الموضة المعاصرة. من مشغلنا في المغرب نحو طموح عالمي، نصمّم حقائب نحتية بمعايير جودة دولية تجمع بين نقاء الخطوط، فخامة الملمس، والعملية اليومية.
                    @else
                        ADRIN est née d’une conviction simple : le savoir-faire marocain mérite sa place parmi les grandes maisons contemporaines. De notre atelier au Maroc vers une ambition internationale, nous façonnons des cabas sculpturaux aux standards d’exigence mondiaux — alliant pureté des lignes, douceur des volumes et élégance durable.
                    @endif
                </p>

                <div class="story-pillars-row">
                    <div>
                        <strong>{{ $isRtl ? '01 · هوية مغربية معاصرة' : '01 · Identité Marocaine' }}</strong>
                        <span>{{ $isRtl ? 'حِرفية أصيلة بأسلوب عصري هادئ.' : 'Un savoir-faire authentique, sans clichés.' }}</span>
                    </div>
                    <div>
                        <strong>{{ $isRtl ? '02 · معايير جودة عالمية' : '02 · Exigence Internationale' }}</strong>
                        <span>{{ $isRtl ? 'خامات منتقاة وتشطيب دقيق لكل تفصيل.' : 'Matières sélectionnées & finitions calibrées.' }}</span>
                    </div>
                    <div>
                        <strong>{{ $isRtl ? '03 · رؤية عابرة للحدود' : '03 · Vision Globale' }}</strong>
                        <span>{{ $isRtl ? 'نحمل الأناقة المغربية نحو العالم.' : 'Porter l’élégance marocaine au-delà des frontières.' }}</span>
                    </div>
                </div>

                <a href="{{ route('collection.index') }}" class="btn-editorial btn-espresso">
                    {{ $isRtl ? 'اكتشفي إبداعاتنا' : 'Découvrir nos créations' }}
                </a>
            </div>
        </div>

        <div class="look-strip-wrap reveal-block" id="shop-the-look">
            <div class="look-strip-head">
                <div>
                    <span class="section-index">04 / LOOKBOOK</span>
                    <h2 class="editorial-h2" style="margin-bottom:0;">{{ $isRtl ? 'إطلالات ADRIN' : 'Silhouettes Signature' }}</h2>
                </div>
                <a href="{{ route('collection.index') }}" class="link-underlined">{{ $isRtl ? 'عرض الكل' : 'Tout voir' }}</a>
            </div>
            <div class="bento-lookbook">
                <a href="{{ route('product.show', 'classic-puffy-tote') }}" class="bento-card bento-lead">
                    <img src="{{ asset('images/adrin/adrin-hero.jpg') }}" alt="Classic Tote" loading="lazy" decoding="async" />
                    <div class="bento-overlay">
                        <span class="bento-tag">01 · SIGNATURE</span>
                        <strong>Le Cabas Classic</strong>
                        <span class="bento-price">1 490 MAD ↗</span>
                    </div>
                </a>
                <div class="bento-stack">
                    <a href="{{ route('product.show', 'wave-soft-tote') }}" class="bento-card">
                        <img src="{{ asset('images/adrin/adrin-wave.jpg') }}" alt="Wave Tote" loading="lazy" decoding="async" />
                        <div class="bento-overlay">
                            <span class="bento-tag">02 · COURBE</span>
                            <strong>Le Cabas Wave</strong>
                            <span class="bento-price">1 390 MAD ↗</span>
                        </div>
                    </a>
                    <a href="{{ route('product.show', 'sculpt-fold-tote') }}" class="bento-card">
                        <img src="{{ asset('images/adrin/adrin-sculpt.jpg') }}" alt="Sculpt Fold" loading="lazy" decoding="async" />
                        <div class="bento-overlay">
                            <span class="bento-tag">03 · ARCHITECTURE</span>
                            <strong>Le Cabas Sculpt</strong>
                            <span class="bento-price">1 650 MAD ↗</span>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Verified Customer Reviews (Automatically hidden when 0 approved reviews exist) -->
@if($approvedReviews->isNotEmpty())
<section class="section-ivory" style="padding-block:3.5rem;" id="customerExperience">
    <div class="container">
        <span class="section-index">{{ $isRtl ? 'تجارب العميلات' : 'EXPÉRIENCE CLIENTE' }}</span>
        <h2 class="editorial-h2">{{ $isRtl ? 'آراء موثقة' : 'Elles portent ADRIN' }}</h2>
        <div class="lookbook-compact-row">
            @foreach($approvedReviews as $review)
                <article style="background:var(--sand);padding:1.35rem;">
                    <div style="color:var(--espresso);margin-bottom:0.5rem;">{{ str_repeat('★', $review->rating) }}</div>
                    <p style="margin:0 0 0.8rem;font-size:0.92rem;">« {{ $review->comment }} »</p>
                    <strong style="font-size:0.84rem;">{{ $review->customer_name }}</strong>
                    @if($review->city)
                        <span style="font-size:0.78rem;color:var(--espresso-soft);"> · {{ $review->city }}</span>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Compact Services & Reassurance -->
<section class="reassurance-section section-ivory">
    <div class="container reassurance-grid">
        <div class="reassurance-item">
            <span class="r-num">01</span>
            <h3>{{ $isRtl ? 'التوصيل لجميع مدن المغرب' : 'Livraison partout au Maroc' }}</h3>
            <p>{{ $isRtl ? 'شحن متتبع خلال 24–72 ساعة.' : 'Expédition suivie 24h–72h ouvrées.' }}</p>
        </div>
        <div class="reassurance-item">
            <span class="r-num">02</span>
            <h3>{{ $isRtl ? 'الدفع عند الاستلام' : 'Paiement à la livraison' }}</h3>
            <p>{{ $isRtl ? 'ادفعي نقداً عند استلام حقيبتك.' : 'Réglez en espèces à la réception.' }}</p>
        </div>
        <div class="reassurance-item">
            <span class="r-num">03</span>
            <h3>{{ $isRtl ? 'مرافقة عبر واتساب' : 'Assistance WhatsApp' }}</h3>
            <p>{{ $isRtl ? 'استشارة شخصية وتتبع سريع.' : 'Conseil personnalisé & suivi rapide.' }}</p>
        </div>
        <div class="reassurance-item">
            <span class="r-num">04</span>
            <h3>{{ $isRtl ? 'إبداعات ADRIN الأصلية' : 'Créations ADRIN' }}</h3>
            <p>{{ $isRtl ? 'مصنوعة في مشغلنا بالمغرب.' : 'Façonnées dans notre atelier au Maroc.' }}</p>
        </div>
    </div>
</section>
@endsection
