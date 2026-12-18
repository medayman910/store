@extends('layouts.storefront')

@section('content')
@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $heroCta = $isRtl ? ($hero['cta_ar'] ?? 'اكتشف التشكيلة') : ($hero['cta_fr'] ?? 'Découvrir la collection');

    $p0 = $products->get(0);
    $p1 = $products->get(1) ?? $p0;
    $p2 = $products->get(2) ?? $p0;

    $campaignSlides = [
        [
            'image' => asset('images/adrin/hero-motion-poster.jpg'),
            'motion_gif' => asset('images/adrin/hero-motion.gif'),
            'is_motion' => true,
            'obj_pos' => '50% 50%',
            'kicker_fr' => 'DESIGN · CHARACTER · CRAFTSMANSHIP',
            'kicker_ar' => 'التصميم · الشخصية · الحرفية',
            'title_fr' => $hero['title_fr'] ?? 'Sculpted',
            'italic_fr' => $hero['italic_fr'] ?? 'for Movement.',
            'title_ar' => $hero['title_ar'] ?? 'منحوتة',
            'italic_ar' => $hero['italic_ar'] ?? 'للحركة.',
            'lead_fr' => $hero['lead_fr'] ?? 'Bagagerie de déplacement et de voyage court, dessinée et façonnée au Maroc selon une grammaire formelle inspirée du Grand Tourisme.',
            'lead_ar' => $hero['lead_ar'] ?? 'حقائب للتنقل والسفر القصير، مصممة ومصنوعة في المغرب بلغة تصميمية مستوحاة من عالم السيارات الفاخرة.',
            'chapter_fr' => 'Design',
            'chapter_ar' => 'التصميم',
            'product' => $p0,
        ],
        [
            'image' => asset('images/adrin/hero-campaign-2.jpg'),
            'obj_pos' => '50% 45%',
            'kicker_fr' => 'GRAND TOURING · PROPORTIONS & TENUE',
            'kicker_ar' => 'GRAND TOURING · الهندسة والثبات',
            'title_fr' => 'Lignes tendues.',
            'italic_fr' => 'Caractère assumé.',
            'title_ar' => 'خطوط مشدودة.',
            'italic_ar' => 'شخصية واضحة.',
            'lead_fr' => 'Des volumes calibrés pour accompagner vos trajets quotidiens comme vos escapades de 48 heures — sans compromis sur la tenue.',
            'lead_ar' => 'أحجام متوازنة ترافقك في تنقلاتك اليومية ورحلات نهاية الأسبوع بكل ثبات وأناقة معاصرة.',
            'chapter_fr' => 'Character',
            'chapter_ar' => 'الشخصية',
            'product' => $p1,
        ],
        [
            'image' => asset('images/adrin/hero-campaign-3.jpg'),
            'obj_pos' => '50% 18%',
            'kicker_fr' => 'DESIGNED & CRAFTED IN MOROCCO',
            'kicker_ar' => 'صُممت وصُنعت في المغرب',
            'title_fr' => 'Maîtrise marocaine.',
            'italic_fr' => 'Esprit Grand Tourisme.',
            'title_ar' => 'حرفية مغربية.',
            'italic_ar' => 'برؤية عالمية.',
            'lead_fr' => 'Ni sac de sport, ni maroquinerie figée : une nouvelle signature marocaine de mobilité contemporaine.',
            'lead_ar' => 'ليست حقيبة رياضية ولا جلداً تقليدياً — بل هوية مغربية جديدة لحقائب التنقل والسفر القصير.',
            'chapter_fr' => 'Craftsmanship',
            'chapter_ar' => 'الحرفية',
            'product' => $p2,
        ],
    ];
@endphp

<!-- Cinematic Grand Touring Hero -->
<section class="hero-campaign-cinema" id="hero" aria-label="ADRIN Grand Touring">
    <div class="hero-cinema-slides" id="heroCinemaSlides">
        @foreach($campaignSlides as $idx => $cs)
            @php
                $slideKicker = $isRtl ? $cs['kicker_ar'] : $cs['kicker_fr'];
                $slideTitle = $isRtl ? $cs['title_ar'] : $cs['title_fr'];
                $slideItalic = $isRtl ? $cs['italic_ar'] : $cs['italic_fr'];
                $slideLead = $isRtl ? $cs['lead_ar'] : $cs['lead_fr'];
            @endphp
            <article class="hero-cinema-slide {{ $idx === 0 ? 'is-active' : '' }}" data-cinema-slide="{{ $idx }}" aria-hidden="{{ $idx === 0 ? 'false' : 'true' }}">
                <!-- Instant 26KB Poster + Zero-LCP Deferred Motion Layer -->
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

                <!-- Grand Touring Editorial Typography -->
                <div class="container hero-cinema-content">
                    <div class="hero-cinema-copy">
                        <div class="gt-hero-emblem" dir="ltr">
                            <span class="gt-emblem-brand">A D R I N</span>
                            <span class="gt-emblem-sep" aria-hidden="true"></span>
                            <span class="gt-emblem-sub">GRAND TOURING</span>
                        </div>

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
                                {{ $isRtl ? 'فلسفة ADRIN' : 'Philosophie GT' }}
                                <span aria-hidden="true">{{ $isRtl ? '←' : '→' }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <!-- Bottom Precision Chapter Bar -->
    <div class="hero-cinema-footer">
        <div class="container hero-cinema-controls">
            <div class="hero-chapter-tabs" role="tablist" aria-label="Chapitres ADRIN Grand Touring">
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

<!-- Precision Telemetry Manifesto Strip -->
<section class="gt-telemetry-bar" aria-label="ADRIN Pillars">
    <div class="container gt-telemetry-grid">
        <div class="gt-telemetry-cell">
            <span class="gt-telemetry-kicker"><em>01</em> DESIGN</span>
            <p>{{ $isRtl ? 'خطوط نحتية وتوازن هندسي مستوحى من جماليات السيارات الفاخرة.' : 'Lignes sculpturales & proportions tendues inspirées du design Grand Tourisme.' }}</p>
        </div>
        <div class="gt-telemetry-cell">
            <span class="gt-telemetry-kicker"><em>02</em> CHARACTER</span>
            <p>{{ $isRtl ? 'حضور معاصر صُمم للتنقل اليومي ورحلات السفر القصير دون تكلف.' : 'Une présence sobre et affirmée, pensée pour le déplacement et le voyage court.' }}</p>
        </div>
        <div class="gt-telemetry-cell">
            <span class="gt-telemetry-kicker"><em>03</em> CRAFTSMANSHIP</span>
            <p>{{ $isRtl ? 'مصممة ومصنوعة في المغرب بدقة عالية وفحص فردي لكل قطعة.' : 'Designed & Crafted in Morocco — finitions calibrées et contrôle pièce par pièce.' }}</p>
        </div>
    </div>
</section>

<!-- Band 1: Grand Touring Line Showcase -->
<section class="signature-section section-ivory" id="signature">
    <div class="container">
        <div class="editorial-head-row reveal-block">
            <div>
                <span class="section-index">01 // {{ $isRtl ? 'تشكيلة GRAND TOURING' : 'GRAND TOURING LINE' }}</span>
                <h2 class="editorial-h2">{{ $isRtl ? 'حقائب التنقل والسفر القصير' : 'Sculpted for Movement' }}</h2>
            </div>

            <div class="signature-quick-tabs" id="homeQuickTabs">
                <button type="button" class="q-tab active" data-home-line="all">{{ $isRtl ? 'الكل' : 'Toutes' }}</button>
                @foreach($collections as $col)
                    <button type="button" class="q-tab" data-home-line="{{ $col->slug }}">{{ $col->getName($locale) }}</button>
                @endforeach
            </div>

            <a href="{{ route('collection.index') }}" class="link-underlined">{{ $isRtl ? 'عرض التشكيلة كاملة' : 'Tout voir' }}</a>
        </div>

        <div class="signature-grid" id="homeSignatureGrid">
            @foreach($products as $product)
                @include('storefront._product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
</section>

<!-- Band 2: Design · Character · Craftsmanship (Carbon Obsidian Showcase) -->
<section class="compact-atelier-band section-espresso" id="atelier">
    <div class="container compact-atelier-grid reveal-block">
        <div>
            <span class="section-index light">02 // {{ $isRtl ? 'الهندسة والحرفية · المغرب' : 'DESIGN · CHARACTER · CRAFTSMANSHIP' }}</span>
            <h2 class="editorial-h2 light">
                <span>{{ $isRtl ? ($atelier['title_ar'] ?? 'دقة التصميم الهندسي.') : ($atelier['title_fr'] ?? 'Précision de ligne.') }}</span><br />
                <em class="italic-serif">{{ $isRtl ? ($atelier['italic_ar'] ?? 'صُممت وصُنعت في المغرب.') : ($atelier['italic_fr'] ?? 'Designed & Crafted in Morocco.') }}</em>
            </h2>
            <p class="editorial-body light">
                {{ $isRtl ? ($atelier['body_ar'] ?? 'كل حقيبة من ADRIN تُصمّم كجسم معماري متوازن للحركة: هيكل يحافظ على ثباته، خامات عالية التحمل بملمس مطفي، وتشطيبات معدنية مصقولة داخل مشغلنا بالمغرب.') : ($atelier['body_fr'] ?? 'Chaque pièce ADRIN est pensée comme une carrosserie de voyage : volume structuré qui conserve sa ligne en mouvement, matières techniques au toucher mat et finitions brossées façonnées dans notre atelier au Maroc.') }}
            </p>
            <div class="atelier-mini-grid">
                <div><strong>01 · Architecture</strong><span>{{ $isRtl ? 'خطوط مشدودة وثبات هندسي مستوحى من سيارات الـ GT.' : 'Proportions tendues & tenue structurelle d’esprit GT.' }}</span></div>
                <div><strong>02 · Mobility</strong><span>{{ $isRtl ? 'مثالية للتنقل اليومي ورحلات 24–72 ساعة.' : 'Calibrée pour le rythme urbain et les escapades 48h.' }}</span></div>
                <div><strong>03 · Materiality</strong><span>{{ $isRtl ? 'خامات عالية التحمل وإكسسوارات معدنية مصقولة.' : 'Matières haute tenue & quincaillerie brossée.' }}</span></div>
                <div><strong>04 · Atelier Maroc</strong><span>{{ $isRtl ? 'تجميع متقن وفحص فردي قبل التسليم.' : 'Montage de précision & contrôle individuel.' }}</span></div>
            </div>
        </div>

        <div class="atelier-mosaic">
            <div class="mosaic-large">
                <img src="{{ asset('images/adrin/adrin-atelier.jpg') }}" alt="Atelier ADRIN Maroc" class="espresso-grade parallax-img" loading="lazy" decoding="async" />
            </div>
            <div class="mosaic-side">
                <img src="{{ asset('images/adrin/adrin-hero.jpg') }}" alt="ADRIN Grand Touring Architecture" loading="lazy" decoding="async" />
                <img src="{{ asset('images/adrin/adrin-classic.jpg') }}" alt="ADRIN Craftsmanship Details" loading="lazy" decoding="async" />
            </div>
        </div>
    </div>
</section>

<!-- Band 3: Brand Positioning Manifesto + Silhouettes in Motion -->
<section class="story-global-section section-sand" id="notre-histoire">
    <div class="container">
        <div class="story-global-grid reveal-block">
            <div class="story-global-media">
                <img src="{{ asset('images/adrin/adrin-hero.jpg') }}" alt="{{ $isRtl ? 'ADRIN Grand Touring — المغرب' : 'ADRIN Grand Touring — Maroc' }}" class="parallax-img" loading="lazy" decoding="async" />
                <div class="story-origin-tag">
                    <span>GRAND TOURING · MAROC</span>
                    <strong>SCULPTED FOR MOVEMENT.</strong>
                </div>
            </div>

            <div class="story-global-copy">
                <span class="section-index">03 // {{ $isRtl ? 'رؤية العلامة' : 'MANIFESTO' }}</span>
                <h2 class="editorial-h2">
                    @if($isRtl)
                        <span>لغة تصميمية جديدة</span> <em class="italic-serif">للتنقل والسفر القصير.</em>
                    @else
                        <span>Un nouveau langage</span> <em class="italic-serif">du voyage court.</em>
                    @endif
                </h2>
                <p class="editorial-body">
                    @if($isRtl)
                        لا تنتمي ADRIN إلى عالم الحقائب الرياضية، ولا إلى الماروكينيري الكلاسيكية الجامدة، ولا إلى إكسسوارات السيارات النمطية. بل هي دار مغربية متخصصة في تصميم وصناعة حقائب التنقل والسفر القصير، تستلهم من عالم السيارات الفاخرة دقة الخطوط، قوة الحضور، وتوازن الوظيفة مع الجمال.
                    @else
                        ADRIN ne s’inscrit ni dans l’univers du sac de sport, ni dans la maroquinerie traditionnelle figée, ni dans l’accessoire automobile démonstratif. Notre maison marocaine conçoit des sacs de déplacement et de voyage court, traduisant l’exigence formelle des grandes automobiles de Grand Tourisme en objets de mouvement intemporels.
                    @endif
                </p>

                <div class="story-pillars-row">
                    <div>
                        <strong>{{ $isRtl ? '01 · لغة الـ Grand Touring' : '01 · Grammaire GT' }}</strong>
                        <span>{{ $isRtl ? 'انسيابية وخطوط معمارية بلا مبالغة.' : 'Tension des lignes, sobriété et allure.' }}</span>
                    </div>
                    <div>
                        <strong>{{ $isRtl ? '02 · رفيقة السفر القصير' : '02 · Mobilité 48h' }}</strong>
                        <span>{{ $isRtl ? 'تنظيم عملي للتنقل والرحلات القصيرة.' : 'Pensée pour le départ, la route et la cabine.' }}</span>
                    </div>
                    <div>
                        <strong>{{ $isRtl ? '03 · صُنعت في المغرب' : '03 · Crafted in Morocco' }}</strong>
                        <span>{{ $isRtl ? 'معايير جودة عالمية من مشغلنا بالمغرب.' : 'Exigence internationale, née au Maroc.' }}</span>
                    </div>
                </div>

                <a href="{{ route('collection.index') }}" class="btn-editorial btn-espresso">
                    {{ $isRtl ? 'استكشف التشكيلة' : 'Explorer la collection' }}
                </a>
            </div>
        </div>

        @if($products->isNotEmpty())
        <div class="look-strip-wrap reveal-block" id="shop-the-look">
            <div class="look-strip-head">
                <div>
                    <span class="section-index">04 // {{ $isRtl ? 'إطلالات في حركة' : 'SILHOUETTES IN MOTION' }}</span>
                    <h2 class="editorial-h2" style="margin-bottom:0;">{{ $isRtl ? 'توقيعات ADRIN' : 'Pièces Signature' }}</h2>
                </div>
                <a href="{{ route('collection.index') }}" class="link-underlined">{{ $isRtl ? 'عرض الكل' : 'Tout voir' }}</a>
            </div>
            <div class="bento-lookbook">
                @if($p0)
                <a href="{{ route('product.show', $p0->slug) }}" class="bento-card bento-lead">
                    <img src="{{ $p0->imageUrl($p0->secondary_image ?: $p0->primary_image) }}" alt="{{ $p0->localized('name', $locale) }}" loading="lazy" decoding="async" />
                    <div class="bento-overlay">
                        <span class="bento-tag">01 · GRAND TOURING</span>
                        <strong>{{ $p0->localized('name', $locale) }}</strong>
                        <span class="bento-price" dir="ltr">{{ number_format((float) $p0->price, 0, ',', ' ') }} MAD ↗</span>
                    </div>
                </a>
                @endif
                <div class="bento-stack">
                    @if($p1)
                    <a href="{{ route('product.show', $p1->slug) }}" class="bento-card">
                        <img src="{{ $p1->imageUrl($p1->primary_image) }}" alt="{{ $p1->localized('name', $locale) }}" loading="lazy" decoding="async" />
                        <div class="bento-overlay">
                            <span class="bento-tag">02 · CHARACTER</span>
                            <strong>{{ $p1->localized('name', $locale) }}</strong>
                            <span class="bento-price" dir="ltr">{{ number_format((float) $p1->price, 0, ',', ' ') }} MAD ↗</span>
                        </div>
                    </a>
                    @endif
                    @if($p2)
                    <a href="{{ route('product.show', $p2->slug) }}" class="bento-card">
                        <img src="{{ $p2->imageUrl($p2->primary_image) }}" alt="{{ $p2->localized('name', $locale) }}" loading="lazy" decoding="async" />
                        <div class="bento-overlay">
                            <span class="bento-tag">03 · ARCHITECTURE</span>
                            <strong>{{ $p2->localized('name', $locale) }}</strong>
                            <span class="bento-price" dir="ltr">{{ number_format((float) $p2->price, 0, ',', ' ') }} MAD ↗</span>
                        </div>
                    </a>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>
</section>

<!-- Verified Customer Reviews (Automatically hidden when 0 approved reviews exist) -->
@if($approvedReviews->isNotEmpty())
<section class="section-ivory" style="padding-block:3.5rem;" id="customerExperience">
    <div class="container">
        <span class="section-index">{{ $isRtl ? 'تجارب العملاء' : 'EXPÉRIENCE CLIENT' }}</span>
        <h2 class="editorial-h2">{{ $isRtl ? 'آراء موثقة' : 'En mouvement avec ADRIN' }}</h2>
        <div class="lookbook-compact-row">
            @foreach($approvedReviews as $review)
                <article style="background:#FFFFFF;border:1px solid rgba(10,11,13,0.08);padding:1.35rem;">
                    <div style="color:#B85032;margin-bottom:0.5rem;">{{ str_repeat('★', $review->rating) }}</div>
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

<!-- Compact Grand Touring Services -->
<section class="reassurance-section">
    <div class="container reassurance-grid">
        <div class="reassurance-item">
            <span class="r-num">01</span>
            <h3>{{ $isRtl ? 'توصيل سريع بالمغرب' : 'Expédition Express Maroc' }}</h3>
            <p>{{ $isRtl ? 'توصيل متتبع خلال 24–72 ساعة لجميع المدن.' : 'Livraison suivie 24h–72h partout au Maroc.' }}</p>
        </div>
        <div class="reassurance-item">
            <span class="r-num">02</span>
            <h3>{{ $isRtl ? 'الدفع عند الاستلام' : 'Paiement à la réception' }}</h3>
            <p>{{ $isRtl ? 'معاينة الحقيبة قبل الدفع نقداً عند التسليم.' : 'Vérification du colis & règlement en espèces.' }}</p>
        </div>
        <div class="reassurance-item">
            <span class="r-num">03</span>
            <h3>{{ $isRtl ? 'مرافقة عبر واتساب' : 'Conciergerie WhatsApp' }}</h3>
            <p>{{ $isRtl ? 'استشارة شخصية ومتابعة فورية لطلبك.' : 'Conseil dédié & suivi personnalisé 7j/7.' }}</p>
        </div>
        <div class="reassurance-item">
            <span class="r-num">04</span>
            <h3>{{ $isRtl ? 'صُممت وصُنعت في المغرب' : 'Designed & Crafted in Morocco' }}</h3>
            <p>{{ $isRtl ? 'معايير جودة عالية وإبداعات أصلية من مشغل ADRIN.' : 'Pièces originales façonnées dans notre atelier.' }}</p>
        </div>
    </div>
</section>
@endsection
