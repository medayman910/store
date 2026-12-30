@extends('layouts.storefront')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $activeVariants = $product->variants->where('is_active', true)->values();
    $defaultVariant = $activeVariants->firstWhere('stock_quantity', '>', 0) ?? $activeVariants->first();
    $defaultStock = (int) ($defaultVariant?->stock_quantity ?? 0);
    $allowPreorder = (bool) $product->allow_preorder;
    $canBuyDefault = $defaultStock > 0 || $allowPreorder;
    $gallery = array_values(array_unique(array_filter(array_merge(
        [$product->primary_image],
        is_array($product->gallery_images) ? $product->gallery_images : [],
        [$product->secondary_image]
    ))));
    $galleryUrls = array_values(array_map(fn ($p) => $product->imageUrl($p), $gallery));
    $leadImg = $galleryUrls[0] ?? $product->imageUrl($product->primary_image);
    $whatsapp = preg_replace('/[^0-9]/', '', \App\Models\StoreSetting::getValue('whatsapp_number', '212600000000'));

    // Pricing & Per-Product Admin-Controlled Duo Offer
    $unitPrice = (float) $product->price;
    $formattedPrice = number_format($unitPrice, 0, ',', ' ') . ' MAD';
    $duo = \App\Services\BundleOffer::forProduct($product);
    $duoQty = (int) $duo['min_qty'];
    $duoPct = (float) $duo['percent'];
    $duoRaw = $unitPrice * $duoQty;
    $duoDiscount = \App\Services\BundleOffer::discountForProduct($product, $duoRaw, $duoQty);
    $duoFinal = max(0, $duoRaw - $duoDiscount);

    // Shipping & Dynamic Estimated Delivery Date (Casablanca timezone)
    $pdpShipping = \App\Models\ShippingZone::resolveForCity(null);
    $pdpFreeShipping = (bool) ($pdpShipping['is_free'] ?? false);
    $nowMa = now('Africa/Casablanca');
    $etaStart = $nowMa->copy()->addDays(2);
    if ($etaStart->isSunday()) {
        $etaStart->addDay();
    }
    $etaEnd = $etaStart->copy()->addDay();
    if ($etaEnd->isSunday()) {
        $etaEnd->addDay();
    }
    $etaLocale = $isRtl ? 'ar' : 'fr';
    $etaText = $etaStart->locale($etaLocale)->translatedFormat('l j F') . ' – ' . $etaEnd->locale($etaLocale)->translatedFormat('l j F');

    // Approved Customer Reviews
    $approvedReviews = $product->reviews()->latest()->get();
    $reviewsCount = $approvedReviews->count();
    $avgRating = $reviewsCount > 0 ? round((float) $approvedReviews->avg('rating'), 1) : 0;
    $topReview = $approvedReviews->first();

    $editorialSub = $product->localized('subtitle', $locale)
        ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->localized('description', $locale)), 95);

    $angleLabels = $isRtl
        ? ['01 · النظرة الكاملة', '02 · تفاصيل الحقيبة', '03 · الخياطة والإكسسوارات', '04 · الحجم والتفاصيل']
        : ['01 · Vue signature', '02 · Volume & silhouette', '03 · Détails & finitions', '04 · Intérieur & atelier'];
@endphp

@section('title', ($product->meta_title ?: $product->localized('name', $locale)) . ' — ADRIN')
@section('meta_description', $product->meta_description ?: $product->localized('description', $locale))
@section('og_type', 'product')
@section('og_image', $leadImg)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/adrin-pdp.css') }}?v={{ @filemtime(public_path('css/adrin-pdp.css')) ?: 1 }}" />
@endpush

@push('structured_data')
@php
    $jsonLd = [
        '@context' => 'https://schema.org/',
        '@type' => 'Product',
        'name' => $product->name_fr,
        'image' => [$leadImg],
        'description' => $product->description_fr,
        'brand' => ['@type' => 'Brand', 'name' => 'ADRIN'],
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'MAD',
            'price' => number_format($unitPrice, 2, '.', ''),
            'availability' => $product->in_stock
                ? 'https://schema.org/InStock'
                : ($allowPreorder ? 'https://schema.org/PreOrder' : 'https://schema.org/OutOfStock'),
        ],
    ];
    if ($reviewsCount > 0) {
        $jsonLd['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => $avgRating,
            'reviewCount' => $reviewsCount,
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div class="apdp-page" id="pdpRoot"
    data-product-name="{{ $product->localized('name', $locale) }}"
    data-unit-price="{{ $unitPrice }}"
    data-allow-preorder="{{ $allowPreorder ? '1' : '0' }}"
    data-duo-enabled="{{ $duo['enabled'] ? '1' : '0' }}"
    data-duo-min-qty="{{ $duoQty }}"
    data-duo-percent="{{ $duoPct }}"
    data-default-variant="{{ $defaultVariant?->id ?? 0 }}"
    data-default-color="{{ $defaultVariant?->color?->getName($locale) ?? '' }}"
    data-default-stock="{{ $defaultStock }}"
    data-default-image="{{ $leadImg }}"
    data-review-url="{{ route('store.reviews.store', $product->slug) }}"
>
    <!-- Flush High-Contrast Top Ribbon Directly Under Header (Zero Empty Gap on Mobile & Desktop) -->
    <div class="apdp-top-ribbon">
        <div class="container apdp-ribbon-inner">
            <a href="{{ route('collection.index') }}" class="apdp-ribbon-back">
                <span aria-hidden="true">{{ $isRtl ? '→' : '←' }}</span>
                <span>{{ $isRtl ? 'المجموعات' : 'Collections' }}</span>
                <span class="apdp-ribbon-sep">/</span>
                <strong>{{ $product->localized('name', $locale) }}</strong>
            </a>

            @if($pdpFreeShipping)
                <span class="apdp-ribbon-perk is-free">✓ {{ $isRtl ? 'التوصيل بالمجان' : 'Livraison offerte' }}</span>
            @elseif($duo['enabled'])
                <button type="button" class="apdp-ribbon-perk" id="apdpRibbonDuoBtn">
                    {{ $isRtl ? "عرض قطعتين −" . (int) $duoPct . "%" : "Offre Duo −" . (int) $duoPct . "%" }}
                </button>
            @else
                <span class="apdp-ribbon-perk">{{ $isRtl ? 'الدفع عند الاستلام' : 'Paiement à la livraison' }}</span>
            @endif
        </div>
    </div>

    <!-- HERO SPLIT: INTERACTIVE CINEMA GALLERY + HIGH-CONTRAST CONVERSION PANEL -->
    <section class="apdp-hero">
        <div class="container apdp-grid">

            <!-- UNIFIED INTERACTIVE CINEMA GALLERY (Main Stage + Arrows + Swipe + Thumbnail Strip) -->
            <div class="apdp-cinema-gallery" id="apdpCinemaGallery" data-total-slides="{{ count($galleryUrls) }}">
                <div class="apdp-stage-frame" id="apdpStageFrame" data-zoom-src="{{ $leadImg }}">
                    <img
                        src="{{ $leadImg }}"
                        alt="{{ $product->localized('name', $locale) }}"
                        id="apdpHeroImg"
                        fetchpriority="high"
                    />

                    <!-- Top Floating Editorial Plates -->
                    <div class="apdp-stage-top">
                        <span class="apdp-stage-tag {{ $pdpFreeShipping ? 'is-free' : '' }}">
                            {{ $pdpFreeShipping ? ($isRtl ? 'التوصيل بالمجان' : 'Livraison Offerte') : ($isRtl ? 'مشغل المغرب' : 'Atelier Maroc') }}
                        </span>
                        @if(count($galleryUrls) > 1)
                            <span class="apdp-stage-counter" id="apdpStageCounter">01 / {{ str_pad((string) count($galleryUrls), 2, '0', STR_PAD_LEFT) }}</span>
                        @endif
                    </div>

                    @if(count($galleryUrls) > 1)
                        <button type="button" class="apdp-arrow prev" id="apdpPrevBtn" aria-label="{{ $isRtl ? 'الصورة السابقة' : 'Photo précédente' }}">‹</button>
                        <button type="button" class="apdp-arrow next" id="apdpNextBtn" aria-label="{{ $isRtl ? 'الصورة التالية' : 'Photo suivante' }}">›</button>
                    @endif

                    <!-- Bottom Editorial Caption + Zoom Trigger -->
                    <div class="apdp-stage-foot">
                        <span class="apdp-stage-caption" id="apdpStageCaption">{{ $angleLabels[0] }}</span>
                        <span class="apdp-stage-zoom-btn">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M11 8v6M8 11h6"/></svg>
                            {{ $isRtl ? 'تكبير' : 'Zoom' }}
                        </span>
                    </div>
                </div>

                @if(count($galleryUrls) > 1)
                    <!-- Equal-Grid Interactive Thumbnail Strip (Instant Visual Access to All Angles) -->
                    <div class="apdp-thumb-strip" id="apdpThumbStrip">
                        @foreach($galleryUrls as $idx => $url)
                            <button
                                type="button"
                                class="apdp-thumb-btn {{ $idx === 0 ? 'active' : '' }}"
                                data-apdp-slide="{{ $idx }}"
                                data-apdp-src="{{ $url }}"
                                data-apdp-caption="{{ $angleLabels[$idx] ?? ($angleLabels[0]) }}"
                                aria-label="Photo {{ $idx + 1 }}"
                            >
                                <img src="{{ $url }}" alt="{{ $product->localized('name', $locale) }} {{ $idx + 1 }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}" />
                                <span class="apdp-thumb-idx">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- HIGH-CONTRAST STICKY CONVERSION PANEL -->
            <div class="apdp-panel">
                <!-- Kicker + Elegant Limited Stock Indicator -->
                <div class="apdp-meta-row">
                    <span class="apdp-collection-kicker">{{ strtoupper($product->collection?->name_fr ?? 'SIGNATURE') }} · ADRIN</span>
                    <span class="apdp-scarcity-pill {{ ! $canBuyDefault ? 'is-out' : '' }}" id="apdpScarcityPill">
                        <span class="apdp-scarcity-dot"></span>
                        <span id="apdpScarcityText">
                            @if($defaultStock > 0 && $defaultStock <= 5)
                                {{ $isRtl ? "بقيت {$defaultStock} قطع فقط بهذا اللون" : "Dernières pièces · {$defaultStock} restante(s)" }}
                            @elseif($defaultStock > 5)
                                {{ $isRtl ? "إصدار محدود · {$defaultStock} قطعة متوفرة" : "Édition atelier · {$defaultStock} disponible(s)" }}
                            @elseif($allowPreorder)
                                {{ $isRtl ? 'متاح للحجز المسبق' : 'Ouvert sur réservation' }}
                            @else
                                {{ $isRtl ? 'نفد المخزون' : 'Rupture de stock' }}
                            @endif
                        </span>
                    </span>
                </div>

                <!-- Bold Title + Editorial Italic Sub + Price & Rating -->
                <div class="apdp-heading-block">
                    <h1 class="apdp-title">{{ $product->localized('name', $locale) }}</h1>
                    @if($editorialSub)
                        <p class="apdp-editorial-sub">{{ $editorialSub }}</p>
                    @endif
                    <div class="apdp-price-rating-row">
                        <span class="apdp-price-main">{{ $formattedPrice }}</span>
                        <a href="#pdpReviews" class="apdp-rating-chip">
                            <span class="apdp-stars" aria-hidden="true">
                                @for($s = 1; $s <= 5; $s++)
                                    <span class="{{ $reviewsCount > 0 && $s <= round($avgRating) ? 'is-on' : '' }}">★</span>
                                @endfor
                            </span>
                            @if($reviewsCount > 0)
                                <span>{{ number_format($avgRating, 1) }} ({{ $reviewsCount }})</span>
                            @else
                                <span>{{ $isRtl ? 'تقييمات الزبونات' : 'Avis clientes' }}</span>
                            @endif
                        </a>
                    </div>
                </div>

                <!-- Bold Color Swatches -->
                <div class="apdp-swatches-block">
                    <div class="apdp-block-label">
                        <span>{{ $isRtl ? 'اختاري اللون' : 'Teinte sélectionnée' }}</span>
                        <strong id="apdpColorName">{{ $defaultVariant?->color?->getName($locale) }}</strong>
                    </div>
                    <div class="apdp-swatch-list">
                        @foreach($activeVariants as $variant)
                            @php
                                $vStock = (int) $variant->stock_quantity;
                                $vColor = $variant->color?->getName($locale);
                            @endphp
                            <button
                                type="button"
                                class="apdp-swatch {{ $defaultVariant && $defaultVariant->id === $variant->id ? 'active' : '' }} {{ $vStock <= 0 && ! $allowPreorder ? 'is-out' : '' }}"
                                data-apdp-variant="{{ $variant->id }}"
                                data-apdp-color="{{ $vColor }}"
                                data-apdp-stock="{{ $vStock }}"
                                data-apdp-image="{{ $variant->variant_image ? $product->imageUrl($variant->variant_image) : '' }}"
                            >
                                <span class="apdp-swatch-dot" style="background:{{ $variant->color?->hex_code ?? '#30231F' }}"></span>
                                <span>{{ $vColor }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Interactive Duo Offer (1 Piece vs 2 Pieces -10% Server-Enforced) -->
                @if($duo['enabled'])
                <div class="apdp-tiers" role="radiogroup" aria-label="{{ $isRtl ? 'خيارات الطلب' : 'Options de commande' }}">
                    <button type="button" class="apdp-tier-card active" data-apdp-tier-qty="1">
                        <div class="apdp-tier-left">
                            <span class="apdp-tier-radio"></span>
                            <div>
                                <div class="apdp-tier-name">{{ $isRtl ? 'قطعة واحدة' : '1 Pièce · Signature' }}</div>
                                <span class="apdp-tier-sub">{{ $isRtl ? 'مع كيس الحماية الفاخر ADRIN مجاناً' : 'Pochon en coton ADRIN offert' }}</span>
                            </div>
                        </div>
                        <div class="apdp-tier-prices">
                            <span class="apdp-tier-now">{{ $formattedPrice }}</span>
                        </div>
                    </button>

                    <button type="button" class="apdp-tier-card" data-apdp-tier-qty="{{ $duoQty }}">
                        <div class="apdp-tier-left">
                            <span class="apdp-tier-radio"></span>
                            <div>
                                <div class="apdp-tier-name">
                                    <span>{{ $isRtl ? "قطعتان · عرض خاص" : "{$duoQty} Pièces · Offre Duo" }}</span>
                                    <span class="apdp-duo-tag">−{{ (int) $duoPct }}%</span>
                                </div>
                                <span class="apdp-tier-sub">
                                    {!! $isRtl
                                        ? "وفّري <strong>" . number_format($duoDiscount, 0, ',', ' ') . " MAD</strong> تلقائياً عند الطلب"
                                        : "Économisez <strong>" . number_format($duoDiscount, 0, ',', ' ') . " MAD</strong> immédiatement" !!}
                                </span>
                            </div>
                        </div>
                        <div class="apdp-tier-prices">
                            <span class="apdp-tier-now">{{ number_format($duoFinal, 0, ',', ' ') }} MAD</span>
                            <span class="apdp-tier-was">{{ number_format($duoRaw, 0, ',', ' ') }} MAD</span>
                        </div>
                    </button>
                </div>
                @endif

                <!-- Dynamic Estimated Delivery Date Box -->
                <div class="apdp-delivery-eta">
                    <div class="apdp-eta-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                        </svg>
                        <div>
                            {!! $isRtl
                                ? "اطلبي اليوم ← التوصيل المتوقع <strong>{$etaText}</strong>"
                                : "Commandez aujourd’hui → Livraison estimée <strong>{$etaText}</strong>" !!}
                        </div>
                    </div>
                    @if($pdpFreeShipping)
                        <span class="apdp-eta-free">{{ $isRtl ? 'مجاني' : 'Gratuit' }}</span>
                    @endif
                </div>

                <!-- High-Impact Primary CTA + Secondary Split -->
                <div class="apdp-cta-stack">
                    <button type="button" class="apdp-btn-buy" id="apdpBuyBtn" @disabled(! $canBuyDefault || ! $defaultVariant)>
                        <span id="apdpBuyLabel">
                            {{ $defaultStock > 0
                                ? ($isRtl ? 'اطلبي الآن · الدفع عند الاستلام' : 'Commander · Paiement à la livraison')
                                : ($allowPreorder ? ($isRtl ? 'احجزي الآن · الدفع عند الاستلام' : 'Réserver · Paiement à la livraison') : ($isRtl ? 'نفد المخزون' : 'Rupture de stock')) }}
                        </span>
                        <span class="apdp-btn-buy-price" id="apdpBuyPrice">{{ $canBuyDefault ? "{$formattedPrice} →" : '' }}</span>
                    </button>

                    <div class="apdp-secondary-row">
                        <button type="button" class="apdp-btn-outline" id="apdpAddBagBtn" @disabled(! $canBuyDefault || ! $defaultVariant)>
                            + {{ $isRtl ? 'أضيفي إلى السلة' : 'Ajouter au panier' }}
                        </button>
                        <a
                            class="apdp-btn-outline"
                            href="https://wa.me/{{ $whatsapp }}?text={{ urlencode('Bonjour ADRIN, je souhaite des renseignements sur ' . $product->name_fr) }}"
                            target="_blank"
                            rel="noopener"
                        >
                            {{ $isRtl ? 'استشارة واتساب' : 'WhatsApp Atelier' }}
                        </a>
                    </div>

                    <div class="apdp-cod-micro">
                        <span>✓ {{ $isRtl ? '0 درهم مقدماً' : '0 MAD à avancer' }}</span>
                        <span>✓ {{ $isRtl ? 'فحص الحقيبة قبل الدفع' : 'Vérification avant paiement' }}</span>
                        <span>✓ {{ $isRtl ? 'استبدال خلال 7 أيام' : 'Échange 7 jours' }}</span>
                    </div>
                </div>

                <!-- Near-CTA Customer Review Spotlight (Real Approved Review or Atelier Proof) -->
                @if($topReview)
                <div class="apdp-proof-card">
                    <img
                        src="{{ $topReview->photo ? $product->imageUrl($topReview->photo) : $leadImg }}"
                        alt="{{ $topReview->customer_name }}"
                        class="apdp-proof-avatar"
                        loading="lazy"
                    />
                    <div class="apdp-proof-body">
                        <div class="apdp-stars" aria-hidden="true">
                            @for($s = 1; $s <= 5; $s++)
                                <span class="{{ $s <= (int) $topReview->rating ? 'is-on' : '' }}">★</span>
                            @endfor
                        </div>
                        <p class="apdp-proof-quote">« {{ \Illuminate\Support\Str::limit($topReview->comment, 95) }} »</p>
                        <div class="apdp-proof-meta">
                            <span><strong>{{ $topReview->customer_name }}</strong>{{ $topReview->city ? " · {$topReview->city}" : '' }}</span>
                            <a href="#pdpReviews">{{ $isRtl ? "كل الآراء ({$reviewsCount})" : "Tous les avis ({$reviewsCount}) →" }}</a>
                        </div>
                    </div>
                </div>
                @else
                <div class="apdp-proof-card">
                    <img src="{{ asset('images/adrin/adrin-atelier.jpg') }}" alt="Atelier ADRIN" class="apdp-proof-avatar" loading="lazy" />
                    <div class="apdp-proof-body">
                        <p class="apdp-proof-quote" style="margin-top:0;">
                            {{ $isRtl ? 'تُسلّم كل حقيبة في كيس الحماية القطني ADRIN بعد فحص جودة دقيق داخل مشغلنا بالمغرب.' : 'Chaque sac est contrôlé à la main dans notre atelier marocain et livré dans son pochon ADRIN.' }}
                        </p>
                        <div class="apdp-proof-meta">
                            <span><strong>ADRIN · Maroc</strong></span>
                            <a href="#pdpReviews">{{ $isRtl ? 'أضيفي أول تقييم ←' : 'Écrire le 1er avis →' }}</a>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Crisp Architectural Accordions (Description Open by Default) -->
                <div class="apdp-accordions">
                    <details open>
                        <summary>
                            <span>{{ $isRtl ? 'التفاصيل والأبعاد' : 'Détails & Dimensions' }}</span>
                            <span class="apdp-acc-plus"></span>
                        </summary>
                        <div class="apdp-acc-content">
                            <p style="margin:0;">{{ $product->localized('description', $locale) }}</p>
                            <dl class="apdp-spec-dl">
                                @if($product->localized('dimensions', $locale))
                                    <div><dt>{{ $isRtl ? 'الأبعاد' : 'Dimensions' }}</dt><dd>{{ $product->localized('dimensions', $locale) }}</dd></div>
                                @endif
                                @if($product->localized('materials', $locale))
                                    <div><dt>{{ $isRtl ? 'الخامات' : 'Matières' }}</dt><dd>{{ $product->localized('materials', $locale) }}</dd></div>
                                @endif
                                @if($product->localized('interior', $locale))
                                    <div><dt>{{ $isRtl ? 'التنظيم الداخلي' : 'Intérieur' }}</dt><dd>{{ $product->localized('interior', $locale) }}</dd></div>
                                @endif
                            </dl>
                        </div>
                    </details>

                    <details>
                        <summary>
                            <span>{{ $isRtl ? 'التوصيل والدفع عند الاستلام' : 'Livraison & Paiement COD' }}</span>
                            <span class="apdp-acc-plus"></span>
                        </summary>
                        <div class="apdp-acc-content">
                            <p style="margin:0;">
                                {{ $pdpFreeShipping
                                    ? ($isRtl ? "التوصيل بالمجان إلى جميع مدن المغرب. افحصي حقيبتكِ قبل الدفع نقداً عند الاستلام، مع استبدال مجاني خلال 7 أيام." : "Livraison offerte partout au Maroc. Vérifiez votre sac à la réception avant de régler en espèces. Échange sous 7 jours.")
                                    : ($isRtl ? "توصيل سريع إلى جميع مدن المغرب. افحصي حقيبتكِ عند الاستلام ثم ادفعي نقداً للموزع، مع إمكانية الاستبدال خلال 7 أيام." : "Livraison rapide partout au Maroc. Contrôlez votre colis à la réception puis réglez en espèces au livreur. Échange sous 7 jours.") }}
                            </p>
                        </div>
                    </details>

                    <details>
                        <summary>
                            <span>{{ $isRtl ? 'العناية والضمان' : 'Entretien & Savoir-faire' }}</span>
                            <span class="apdp-acc-plus"></span>
                        </summary>
                        <div class="apdp-acc-content">
                            <p style="margin:0;">{{ $product->localized('functional_details', $locale) }} {{ $product->localized('care', $locale) }}</p>
                        </div>
                    </details>
                </div>
            </div>
        </div>
    </section>

    <!-- PACKS & OFFRES DUO (FREQUENTLY BOUGHT TOGETHER — ONE-CLICK COD) -->
    @if(isset($productBundles) && $productBundles->isNotEmpty())
    <section class="apdp-bundles" id="pdpBundles" aria-label="{{ $isRtl ? 'عروض الشراء معاً' : 'Packs & Offres Duo' }}">
        <div class="container">
            @foreach($productBundles as $bundle)
                @php
                    $bundleProducts = $bundle->products;
                    $bundleCount = $bundleProducts->count();
                    $regularTotal = $bundle->regular_total;
                    $finalPackPrice = (float) $bundle->bundle_price;
                    $savingsAmt = $bundle->savings_amount;
                    $savingsPct = $bundle->savings_percent;
                    $packBadge = filled($bundle->badge_fr)
                        ? strtoupper($bundle->badge_fr)
                        : ($bundleCount === 2 ? 'PACK DUO' : 'PACK ' . $bundleCount . ' PIÈCES');
                    $ctaPrefix = $bundleCount === 2
                        ? ($isRtl ? 'اطلب الثنائي الآن' : 'Commander le Duo')
                        : ($isRtl ? 'اطلب الباك الآن' : 'Commander le Pack');
                @endphp
                <div
                    class="apdp-bundle-card"
                    data-bundle-card
                    data-bundle-id="{{ $bundle->id }}"
                    data-bundle-name="{{ $bundle->name_fr }}"
                    data-bundle-price="{{ $finalPackPrice }}"
                >
                    <div class="apdp-bundle-head">
                        <div>
                            <span class="apdp-bundle-kicker">{{ $packBadge }} · {{ $isRtl ? 'الشراء معاً' : 'ACHETÉS ENSEMBLE' }}</span>
                            <h2 class="apdp-bundle-title">{{ $bundle->name_fr }}</h2>
                            @if(filled($bundle->subtitle_fr))
                                <p class="apdp-bundle-sub">{{ $bundle->subtitle_fr }}</p>
                            @endif
                        </div>
                        @if($savingsAmt > 0)
                            <span class="apdp-bundle-save-pill">
                                {{ $isRtl ? 'وفّر ' : 'ÉCONOMISEZ ' }}{{ number_format($savingsAmt, 0, ',', ' ') }} MAD{{ $savingsPct > 0 ? " · −{$savingsPct}%" : '' }}
                            </span>
                        @endif
                    </div>

                    <div class="apdp-bundle-body">
                        <div class="apdp-bundle-items apdp-bundle-items--{{ $bundleCount }}">
                            @foreach($bundleProducts as $bIdx => $bp)
                                @php
                                    $bpVars = $bp->variants
                                        ->where('is_active', true)
                                        ->filter(fn ($v) => $v->stock_quantity > 0 || (bool) $bp->allow_preorder)
                                        ->values();
                                    $bpDefault = $bpVars->firstWhere('stock_quantity', '>', 0) ?? $bpVars->first();
                                    $bpImg = $bpDefault?->variant_image
                                        ? $bp->imageUrl($bpDefault->variant_image)
                                        : $bp->imageUrl($bp->primary_image);
                                    $bpName = $bp->localized('name', $locale);
                                    $bpPrice = (float) ($bpDefault?->effective_price ?? $bp->price);
                                    $isCurrentProduct = $bp->id === $product->id;
                                @endphp
                                @if($bIdx > 0)
                                    <span class="apdp-bundle-plus" aria-hidden="true">+</span>
                                @endif
                                <div
                                    class="apdp-bundle-item"
                                    data-bundle-item
                                    data-product-name="{{ $bpName }}"
                                    data-item-price="{{ $bpPrice }}"
                                    data-item-image="{{ $bpImg }}"
                                    data-variant-id="{{ $bpDefault?->id ?? 0 }}"
                                    data-color-name="{{ $bpDefault?->color?->getName($locale) ?? '' }}"
                                >
                                    <a href="{{ route('product.show', $bp->slug) }}" class="apdp-bundle-media" aria-label="{{ $bpName }}">
                                        <img src="{{ $bpImg }}" alt="{{ $bpName }}" loading="lazy" decoding="async" data-bundle-item-img />
                                    </a>
                                    <div class="apdp-bundle-item-meta">
                                        @if($isCurrentProduct)
                                            <span class="apdp-bundle-current">{{ $isRtl ? 'المنتج الحالي' : 'Ce modèle' }}</span>
                                        @endif
                                        <a href="{{ route('product.show', $bp->slug) }}" class="apdp-bundle-item-name">{{ $bpName }}</a>
                                        <span class="apdp-bundle-item-price">{{ number_format($bpPrice, 0, ',', ' ') }} MAD</span>

                                        @if($bpVars->count() > 1)
                                            <select
                                                class="apdp-bundle-select"
                                                data-bundle-variant-select
                                                aria-label="{{ $isRtl ? 'اختر اللون' : 'Choisir la teinte' }} — {{ $bpName }}"
                                            >
                                                @foreach($bpVars as $bv)
                                                    @php
                                                        $bvColor = $bv->color?->getName($locale) ?? 'Standard';
                                                        $bvImg = $bv->variant_image ? $bp->imageUrl($bv->variant_image) : $bp->imageUrl($bp->primary_image);
                                                    @endphp
                                                    <option
                                                        value="{{ $bv->id }}"
                                                        data-color="{{ $bvColor }}"
                                                        data-price="{{ (float) $bv->effective_price }}"
                                                        data-img="{{ $bvImg }}"
                                                        @selected($bpDefault && $bpDefault->id === $bv->id)
                                                    >
                                                        {{ $bvColor }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @elseif($bpDefault?->color)
                                            <span class="apdp-bundle-single-color">{{ $bpDefault->color->getName($locale) }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="apdp-bundle-summary">
                            <div class="apdp-bundle-pricing">
                                @if($savingsAmt > 0)
                                    <span class="apdp-bundle-was">{{ number_format($regularTotal, 0, ',', ' ') }} MAD</span>
                                @endif
                                <strong class="apdp-bundle-now">{{ number_format($finalPackPrice, 0, ',', ' ') }} MAD</strong>
                                <span class="apdp-bundle-note">
                                    {{ $bundleCount }} {{ $isRtl ? 'قطع معاً · الدفع عند الاستلام' : 'pièces incluses · Paiement à la livraison' }}
                                </span>
                            </div>

                            <button type="button" class="apdp-bundle-cta" data-bundle-buy>
                                <span>{{ $ctaPrefix }}</span>
                                <span class="apdp-bundle-cta-price">{{ number_format($finalPackPrice, 0, ',', ' ') }} MAD →</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <!-- RELATED PRODUCTS FROM SAME CATEGORY (HORIZONTAL CAROUSEL) -->
    @if($related->isNotEmpty())
    <section class="apdp-related" id="pdpRelated" aria-labelledby="apdpRelatedTitle">
        <div class="container">
            <div class="apdp-rel-head">
                <div>
                    <span class="apdp-collection-kicker" style="display:block;margin-bottom:0.35rem;">
                        {{ $product->collection ? strtoupper($product->collection->getName($locale)) : ($isRtl ? 'نفس الفئة' : 'MÊME CATÉGORIE') }}
                    </span>
                    <h2 class="apdp-reviews-title" id="apdpRelatedTitle">
                        {{ $isRtl ? 'منتجات مشابهة من نفس الفئة' : 'Produits similaires' }}
                    </h2>
                </div>
                <div class="apdp-rel-controls" aria-label="{{ $isRtl ? 'التنقل بين المنتجات' : 'Navigation carrousel' }}">
                    <button type="button" class="apdp-rel-nav" id="apdpRelPrev" aria-label="{{ $isRtl ? 'السابق' : 'Précédent' }}">‹</button>
                    <button type="button" class="apdp-rel-nav" id="apdpRelNext" aria-label="{{ $isRtl ? 'التالي' : 'Suivant' }}">›</button>
                </div>
            </div>

            <div class="apdp-rel-track" id="apdpRelTrack">
                @foreach($related as $rel)
                    @php
                        $relImg = $rel->imageUrl($rel->primary_image);
                        $relName = $rel->localized('name', $locale);
                        $relPrice = number_format((float) $rel->price, 0, ',', ' ') . ' MAD';
                    @endphp
                    <article class="apdp-rel-card">
                        <a href="{{ route('product.show', $rel->slug) }}" class="apdp-rel-media" aria-label="{{ $relName }}">
                            <img src="{{ $relImg }}" alt="{{ $relName }}" loading="lazy" decoding="async" />
                        </a>
                        <a href="{{ route('product.show', $rel->slug) }}" class="apdp-rel-meta">
                            @if($rel->collection)
                                <span class="apdp-rel-cat">{{ strtoupper($rel->collection->getName($locale)) }}</span>
                            @endif
                            <div class="apdp-rel-row">
                                <h3>{{ $relName }}</h3>
                                <span class="apdp-rel-price">{{ $relPrice }}</span>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- MODERATED CUSTOMER REVIEWS (APPROVED BY ADMIN ONLY — FINAL SECTION) -->
    <section class="apdp-reviews-section" id="pdpReviews">
        <div class="container">
            <div class="apdp-reviews-head">
                <div>
                    <span class="apdp-collection-kicker" style="display:block;margin-bottom:0.35rem;">{{ $isRtl ? 'تقييمات موثّقة' : 'AVIS CLIENTES' }}</span>
                    <h2 class="apdp-reviews-title">
                        {{ $reviewsCount > 0
                            ? ($isRtl ? "آراء الزبونات ({$reviewsCount})" : "Elles portent ADRIN ({$reviewsCount})")
                            : ($isRtl ? 'شاركي رأيكِ بعد الاستلام' : 'Partagez votre avis') }}
                    </h2>
                </div>
                <button type="button" class="apdp-btn-outline" id="apdpToggleReviewBtn">
                    {{ $isRtl ? '+ أضيفي تقييمكِ' : '+ Écrire un avis' }}
                </button>
            </div>

            <form id="apdpReviewForm" class="apdp-review-form" hidden>
                <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true" />
                <div>
                    <label style="margin-bottom:0.35rem;">{{ $isRtl ? 'التقييم *' : 'Votre note *' }}</label>
                    <div class="apdp-star-picker" id="apdpStarPicker">
                        @for($s = 1; $s <= 5; $s++)
                            <button type="button" class="apdp-star-btn active" data-star="{{ $s }}" aria-label="{{ $s }}/5">★</button>
                        @endfor
                    </div>
                    <input type="hidden" id="apdpRevRating" value="5" />
                </div>

                <div class="apdp-rf-row">
                    <label>
                        <span>{{ $isRtl ? 'الاسم *' : 'Nom *' }}</span>
                        <input type="text" id="apdpRevName" required placeholder="{{ $isRtl ? 'سلمى ب.' : 'Salma B.' }}" />
                    </label>
                    <label>
                        <span>{{ $isRtl ? 'المدينة' : 'Ville' }}</span>
                        <input type="text" id="apdpRevCity" placeholder="{{ $isRtl ? 'الدار البيضاء، الرباط...' : 'Casablanca, Rabat...' }}" />
                    </label>
                </div>

                <label>
                    <span>{{ $isRtl ? 'تعليقكِ *' : 'Votre commentaire *' }}</span>
                    <textarea id="apdpRevComment" rows="3" required minlength="6" placeholder="{{ $isRtl ? 'كيف كانت جودة الحقيبة والتوصيل؟' : 'Parlez-nous des finitions, de la taille et de la livraison...' }}"></textarea>
                </label>

                <div id="apdpRevFeedback" class="apdp-rf-feedback" role="alert" aria-live="assertive" hidden></div>

                <div class="apdp-rf-foot">
                    <span style="font-size:0.76rem;color:var(--apdp-muted);">{{ $isRtl ? 'يُنشر التقييم بعد المراجعة والموافقة من الإدارة.' : 'Publié sur la boutique après validation par notre équipe.' }}</span>
                    <button type="submit" class="apdp-btn-buy" id="apdpRevSubmit" style="width:auto;padding:0.85rem 1.75rem;">
                        <span>{{ $isRtl ? 'إرسال التقييم' : 'Envoyer mon avis' }}</span>
                    </button>
                </div>
            </form>

            @if($reviewsCount > 0)
                <div class="apdp-reviews-grid">
                    @foreach($approvedReviews as $rev)
                        <article class="apdp-rev-card">
                            <div class="apdp-rev-top">
                                <span class="apdp-stars" aria-hidden="true">
                                    @for($s = 1; $s <= 5; $s++)
                                        <span class="{{ $s <= (int) $rev->rating ? 'is-on' : '' }}">★</span>
                                    @endfor
                                </span>
                                @if($rev->is_verified)
                                    <span class="apdp-rev-verified">✓ {{ $isRtl ? 'شراء موثّق' : 'Achat vérifié' }}</span>
                                @endif
                            </div>
                            @if($rev->photo)
                                <img src="{{ $product->imageUrl($rev->photo) }}" alt="{{ $rev->customer_name }}" class="apdp-rev-photo" loading="lazy" />
                            @endif
                            <p class="apdp-rev-text">« {{ $rev->comment }} »</p>
                            <div class="apdp-rev-author">
                                <strong>{{ $rev->customer_name }}</strong>{{ $rev->city ? " · {$rev->city}" : '' }}
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p style="margin:0;font-size:0.88rem;color:var(--apdp-muted);">
                    {{ $isRtl ? 'لا توجد تقييمات منشورة بعد. كوني أول من يشارك تجربته!' : 'Aucun avis publié pour le moment. Soyez la première à partager votre expérience.' }}
                </p>
            @endif
        </div>
    </section>

    <!-- HIGH-CONTRAST STICKY MOBILE BUY BAR -->
    <div class="apdp-sticky-bar" id="apdpStickyBar">
        <div class="apdp-sticky-meta">
            <span class="apdp-sticky-name">{{ $product->localized('name', $locale) }} · <em id="apdpStickyColor">{{ $defaultVariant?->color?->getName($locale) }}</em></span>
            <span class="apdp-sticky-price">
                <span id="apdpStickyPriceVal">{{ $formattedPrice }}</span>
                <span class="apdp-sticky-save" id="apdpStickySave" hidden>−{{ (int) $duoPct }}%</span>
            </span>
        </div>
        <button type="button" class="apdp-sticky-cta" id="apdpStickyCta" @disabled(! $canBuyDefault || ! $defaultVariant)>
            {{ $defaultStock > 0 ? ($isRtl ? 'اطلبي الآن ←' : 'Commander →') : ($allowPreorder ? ($isRtl ? 'احجزي الآن' : 'Réserver') : ($isRtl ? 'نفد المخزون' : 'Épuisé')) }}
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script defer src="{{ asset('js/adrin-pdp.js') }}?v={{ @filemtime(public_path('js/adrin-pdp.js')) ?: 1 }}"></script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    window.adrinTrack?.('ViewContent', {
      content_ids: [@json($product->slug)],
      content_name: @json($product->name_fr),
      content_type: 'product',
      value: {{ $unitPrice }},
    }, @json($viewContentEventId ?? null));
  });
</script>
@endpush
