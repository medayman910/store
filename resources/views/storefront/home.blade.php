@extends('layouts.storefront')

@section('content')
@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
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

<!-- Modern Kinetic Multi-Slide Hero -->
<section class="hero-editorial" id="hero">
    <div class="hero-slides" id="heroSlides">
        @foreach($slides as $idx => $slide)
            <div class="hero-slide {{ $idx === 0 ? 'active' : '' }}" data-slide="{{ $idx }}">
                <img src="{{ asset($slide['image']) }}" alt="{{ $slide['alt'] ?? 'ADRIN' }}" class="hero-bg-img" />
            </div>
        @endforeach
        <div class="hero-scrim"></div>
    </div>

    <div class="container hero-content-wrap">
        <div class="hero-minimal-copy">
            <h1 class="hero-display">
                <span>{{ $heroTitle }}</span> <em class="italic-serif">{{ $heroItalic }}</em>
            </h1>
            <p class="hero-lead">{{ $heroLead }}</p>
            <div class="hero-actions">
                <a href="#signature" class="btn-editorial btn-ivory">{{ $heroCta }}</a>
            </div>
        </div>

        <div class="hero-slide-controls" id="heroSlideControls" aria-label="Slides">
            @foreach($slides as $idx => $slide)
                <button type="button" class="slide-prog {{ $idx === 0 ? 'active' : '' }}" data-go-slide="{{ $idx }}">
                    <span>0{{ $idx + 1 }}</span>
                    <div class="prog-bar"><div class="prog-fill"></div></div>
                </button>
            @endforeach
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

<!-- Curved Transition Ivory -> Espresso -->
<div class="curve-divider ivory-to-espresso" aria-hidden="true">
    <svg viewBox="0 0 1440 48" preserveAspectRatio="none"><path d="M0,48 C480,0 960,0 1440,48 L1440,48 L0,48 Z" fill="#30231F"/></svg>
</div>

<!-- Compact Band 1: Atelier & Craftsmanship (Deep Espresso) -->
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
                <img src="{{ asset('images/adrin/adrin-atelier.jpg') }}" alt="Atelier ADRIN" class="espresso-grade parallax-img" />
            </div>
            <div class="mosaic-side">
                <img src="{{ asset('images/adrin/adrin-hero.jpg') }}" alt="ADRIN Volume" />
                <img src="{{ asset('images/adrin/adrin-classic.jpg') }}" alt="ADRIN Handles" />
            </div>
        </div>
    </div>
</section>

<!-- Compact Band 2: Functional Elegance Hotspots + Shop the Look -->
<section class="functional-section section-sand" id="functional">
    <div class="container">
        <div class="functional-grid compact-func reveal-block">
            <div class="hotspot-stage compact-stage">
                <img src="{{ asset('images/adrin/adrin-classic.jpg') }}" alt="ADRIN Classic Fonctionnalités" class="hotspot-base-img" />
                <button type="button" class="hotspot-dot active" style="top: 26%; left: 50%;" data-hotspot="handles" aria-label="Anses"><span>+</span></button>
                <button type="button" class="hotspot-dot" style="top: 39%; left: 50%;" data-hotspot="zipper" aria-label="Zip"><span>+</span></button>
                <button type="button" class="hotspot-dot" style="top: 56%; left: 37%;" data-hotspot="pockets" aria-label="Poches"><span>+</span></button>
                <button type="button" class="hotspot-dot" style="top: 68%; left: 63%;" data-hotspot="capacity" aria-label="Capacité"><span>+</span></button>
                <button type="button" class="hotspot-dot" style="top: 84%; left: 74%;" data-hotspot="hardware" aria-label="Finitions"><span>+</span></button>
            </div>

            <div class="functional-copy">
                <span class="section-index">03 / {{ $isRtl ? 'الأناقة العملية' : 'ERGONOMIE' }}</span>
                <h2 class="editorial-h2">
                    <span>{{ $isRtl ? 'جميلة بطبعها.' : 'Belle par nature.' }}</span>
                    <em class="italic-serif">{{ $isRtl ? 'عملية بقصد.' : 'Pratique par intention.' }}</em>
                </h2>
                <div class="hotspot-detail-panel" id="hotspotDetailPanel"></div>
                <div class="hotspot-pills" id="hotspotPills"></div>
                <a href="{{ route('product.show', 'classic-puffy-tote') }}" class="btn-editorial btn-espresso">
                    {{ $isRtl ? 'اكتشفي بطاقة Classic' : 'Découvrir la fiche Classic' }}
                </a>
            </div>
        </div>

        <div class="look-strip-wrap reveal-block" id="shop-the-look">
            <div class="look-strip-head">
                <span class="section-index">04 / SHOP THE LOOK</span>
                <a href="{{ route('collection.index') }}" class="link-underlined">{{ $isRtl ? 'عرض الكل' : 'Tout voir' }}</a>
            </div>
            <div class="lookbook-compact-row">
                <a href="{{ route('product.show', 'classic-puffy-tote') }}" class="look-mini-card">
                    <img src="{{ asset('images/adrin/adrin-hero.jpg') }}" alt="Classic Tote" />
                    <span>Classic · 1 490 MAD</span>
                </a>
                <a href="{{ route('product.show', 'wave-soft-tote') }}" class="look-mini-card">
                    <img src="{{ asset('images/adrin/adrin-wave.jpg') }}" alt="Wave Tote" />
                    <span>Wave · 1 390 MAD</span>
                </a>
                <a href="{{ route('product.show', 'sculpt-fold-tote') }}" class="look-mini-card">
                    <img src="{{ asset('images/adrin/adrin-sculpt.jpg') }}" alt="Sculpt Fold" />
                    <span>Sculpt · 1 650 MAD</span>
                </a>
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
