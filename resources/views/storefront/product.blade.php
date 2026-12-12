@extends('layouts.storefront')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $activeVariants = $product->variants->where('is_active', true)->values();
    $defaultVariant = $activeVariants->firstWhere('stock_quantity', '>', 0) ?? $activeVariants->first();
    $defaultStock = (int) ($defaultVariant?->stock_quantity ?? 0);
    $totalStock = (int) $product->total_stock;
    $allowPreorder = (bool) $product->allow_preorder;
    $canBuyDefault = $defaultStock > 0 || $allowPreorder;
    $isPreorderDefault = $defaultStock <= 0 && $allowPreorder;
    $preorderNote = $product->localized('preorder_note', $locale)
        ?: ($isRtl ? 'يُجهّز في المشغل خلال 5–7 أيام · الدفع عند الاستلام' : 'Confection atelier sous 5–7 jours · Paiement à la livraison');
    $gallery = $product->gallery_images ?: array_values(array_filter([$product->primary_image, $product->secondary_image]));
    $galleryUrls = array_values(array_map(fn ($p) => $product->imageUrl($p), $gallery));
    $whatsapp = preg_replace('/[^0-9]/', '', \App\Models\StoreSetting::getValue('whatsapp_number', '212600000000'));
    $unitPrice = (float) $product->price;
    $formattedPrice = number_format($unitPrice, 0, ',', ' ') . ' MAD';
    $pdpShipping = \App\Models\ShippingZone::resolveForCity(null);
    $pdpFreeShipping = (bool) ($pdpShipping['is_free'] ?? false);
    $pdpShippingDays = $pdpShipping['estimated_days'] ?? '24–72h';

    $approvedReviews = $product->reviews()->latest()->get();
    $reviewsCount = $approvedReviews->count();
    $avgRating = $reviewsCount > 0 ? round((float) $approvedReviews->avg('rating'), 1) : 0;

    $shortHook = $product->localized('subtitle', $locale)
        ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->localized('description', $locale)), 115);
@endphp

@section('title', ($product->meta_title ?: $product->localized('name', $locale)) . ' — ADRIN')
@section('meta_description', $product->meta_description ?: $product->localized('description', $locale))
@section('og_type', 'product')
@section('og_image', $product->imageUrl($product->primary_image))

@push('structured_data')
@php
    $jsonLd = [
        '@context' => 'https://schema.org/',
        '@type' => 'Product',
        'name' => $product->name_fr,
        'image' => [$product->imageUrl($product->primary_image)],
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
<div class="container pdp-breadcrumb">
    <a href="{{ route('home') }}">{{ $isRtl ? 'الرئيسية' : 'Accueil' }}</a>
    <span>/</span>
    <a href="{{ route('collection.index') }}">{{ $isRtl ? 'المجموعات' : 'Collections' }}</a>
    <span>/</span>
    <span>{{ $product->localized('name', $locale) }}</span>
</div>

<section class="pdp-main section-ivory" id="pdpRoot"
    data-allow-preorder="{{ $allowPreorder ? '1' : '0' }}"
    data-preorder-note="{{ e($preorderNote) }}"
    data-total-stock="{{ $totalStock }}"
    data-unit-price="{{ $unitPrice }}"
    data-formatted-price="{{ $formattedPrice }}"
    data-review-url="{{ route('store.reviews.store', $product->slug) }}"
>
    <div class="container pdp-grid ql-pdp-grid">

        <!-- MOBILE ABOVE-THE-FOLD HEADER (Points 1, 2, 3, 4 — shown above gallery on mobile) -->
        <div class="ql-mobile-header">
            <!-- 1. Subtle Quiet-Luxury Micro-Tags -->
            <div class="ql-micro-tags">
                <span>{{ $isRtl ? 'مشغل المغرب' : 'Atelier Maroc' }}</span>
                <span>{{ $isRtl ? 'مقاس 14"' : 'Format 14"' }}</span>
                <span>{{ $isRtl ? 'سحاب آمن' : 'Zip sécurisé' }}</span>
            </div>

            <!-- 2. Title + Short 1-Line Value Hook -->
            <h1 class="ql-title">{{ $product->localized('name', $locale) }}</h1>
            @if($shortHook)
                <p class="ql-hook">{{ $shortHook }}</p>
            @endif

            <!-- 3. Authentic Rating Line -->
            <a href="#pdpReviews" class="ql-rating-link">
                <span class="ql-stars" aria-hidden="true">
                    @for($s = 1; $s <= 5; $s++)
                        <span class="{{ $reviewsCount > 0 && $s <= round($avgRating) ? 'is-filled' : ($reviewsCount === 0 ? 'is-muted' : '') }}">★</span>
                    @endfor
                </span>
                @if($reviewsCount > 0)
                    <span class="ql-rating-text">
                        {{ number_format($avgRating, 1) }} · {{ $isRtl ? "{$reviewsCount} تقييم" : "{$reviewsCount} avis vérifié(s)" }}
                    </span>
                @else
                    <span class="ql-rating-text">
                        {{ $isRtl ? 'أضيفي أول تقييم' : 'Donner votre avis' }}
                    </span>
                @endif
            </a>

            <!-- 4. Price + Subtle Inclusions Subtitle -->
            <div class="ql-price-stack">
                <span class="ql-price pdp-price">{{ $formattedPrice }}</span>
                <span class="ql-price-sub">
                    {{ $pdpFreeShipping
                        ? ($isRtl ? 'التوصيل بالمجان · كيس الحماية مشمول' : 'Livraison offerte · Pochon ADRIN inclus')
                        : ($isRtl ? 'كيس الحماية مشمول · الدفع عند الاستلام' : 'Pochon ADRIN inclus · Paiement à la livraison') }}
                </span>
            </div>
        </div>

        <!-- 5. PEEK-NEXT HORIZONTAL GALLERY (Mobile) / EDITORIAL STAGE (Desktop) -->
        <div class="ql-gallery-wrap">
            <!-- Desktop Architectural Stage -->
            <div class="pdp-gallery ql-gallery ql-desktop-gallery" id="pdpGallery" data-gallery-count="{{ count($galleryUrls) }}">
                <div class="pdp-thumbs ql-thumbs" id="pdpThumbs">
                    @foreach($galleryUrls as $idx => $url)
                        <button
                            type="button"
                            class="pdp-thumb ql-thumb {{ $idx === 0 ? 'active' : '' }}"
                            data-pdp-thumb="{{ $url }}"
                            data-pdp-index="{{ $idx }}"
                        >
                            <img src="{{ $url }}" alt="{{ $product->localized('name', $locale) }} {{ $idx + 1 }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}" />
                        </button>
                    @endforeach
                </div>

                <div class="pdp-main-stage ql-stage" id="pdpMainStage" data-zoom-src="{{ $galleryUrls[0] ?? $product->imageUrl($product->primary_image) }}">
                    <img
                        src="{{ $galleryUrls[0] ?? $product->imageUrl($product->primary_image) }}"
                        alt="{{ $product->localized('name', $locale) }}"
                        id="pdpMainImg"
                        fetchpriority="high"
                    />

                    @if(count($galleryUrls) > 1)
                        <span class="ql-counter" id="pdpPhotoCounter">1 / {{ count($galleryUrls) }}</span>
                        <button type="button" class="ql-nav prev" id="pdpPrevPhoto" aria-label="{{ $isRtl ? 'الصورة السابقة' : 'Photo précédente' }}">‹</button>
                        <button type="button" class="ql-nav next" id="pdpNextPhoto" aria-label="{{ $isRtl ? 'الصورة التالية' : 'Photo suivante' }}">›</button>
                    @endif

                    <span class="ql-zoom-mark" aria-hidden="true">+</span>
                </div>
            </div>

            <!-- Mobile Peek-Next Swipe Track + Synced Thumbnail Strip -->
            <div class="ql-mobile-carousel">
                <div class="ql-peek-track" id="pdpPeekTrack">
                    @foreach($galleryUrls as $idx => $url)
                        <div class="ql-peek-slide" data-peek-index="{{ $idx }}" data-zoom-src="{{ $url }}">
                            <img
                                src="{{ $url }}"
                                alt="{{ $product->localized('name', $locale) }} {{ $idx + 1 }}"
                                loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                                @if($idx === 0) fetchpriority="high" @endif
                            />
                            @if($idx === 0 && count($galleryUrls) > 1)
                                <span class="ql-peek-counter">{{ $idx + 1 }} / {{ count($galleryUrls) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if(count($galleryUrls) > 1)
                    <div class="ql-mobile-thumbs" id="pdpMobileThumbs">
                        @foreach($galleryUrls as $idx => $url)
                            <button
                                type="button"
                                class="ql-mthumb {{ $idx === 0 ? 'active' : '' }}"
                                data-peek-goto="{{ $idx }}"
                                aria-label="Photo {{ $idx + 1 }}"
                            >
                                <img src="{{ $url }}" alt="{{ $product->localized('name', $locale) }} {{ $idx + 1 }}" loading="lazy" />
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- RIGHT / CONVERSION COLUMN -->
        <div class="pdp-info-sticky ql-info">
            <!-- Desktop Header (hidden on mobile since shown above gallery) -->
            <div class="ql-desktop-header">
                <div class="ql-micro-tags">
                    <span>{{ $isRtl ? 'مشغل المغرب' : 'Atelier Maroc' }}</span>
                    <span>{{ $isRtl ? 'مقاس 14"' : 'Format 14"' }}</span>
                    <span>{{ $isRtl ? 'سحاب آمن' : 'Zip sécurisé' }}</span>
                </div>

                <div class="ql-kicker-line">
                    <span>{{ strtoupper($product->collection?->name_fr ?? 'SIGNATURE') }} · ADRIN</span>
                    <span class="ql-availability" id="pdpStockTag">
                        @if($defaultStock > 0 && $defaultStock <= 5)
                            {{ $isRtl ? 'إصدار محدود' : 'Série limitée' }}
                        @elseif($defaultStock > 0)
                            {{ $isRtl ? 'متوفر' : 'Disponible' }}
                        @elseif($allowPreorder)
                            {{ $isRtl ? 'حجز مسبق' : 'Sur réservation' }}
                        @else
                            {{ $isRtl ? 'نفد المخزون' : 'Épuisé' }}
                        @endif
                    </span>
                </div>

                <h1 class="ql-title">{{ $product->localized('name', $locale) }}</h1>
                @if($shortHook)
                    <p class="ql-hook">{{ $shortHook }}</p>
                @endif

                <a href="#pdpReviews" class="ql-rating-link">
                    <span class="ql-stars" aria-hidden="true">
                        @for($s = 1; $s <= 5; $s++)
                            <span class="{{ $reviewsCount > 0 && $s <= round($avgRating) ? 'is-filled' : ($reviewsCount === 0 ? 'is-muted' : '') }}">★</span>
                        @endfor
                    </span>
                    @if($reviewsCount > 0)
                        <span class="ql-rating-text">
                            {{ number_format($avgRating, 1) }} · {{ $isRtl ? "{$reviewsCount} تقييم" : "{$reviewsCount} avis vérifié(s)" }}
                        </span>
                    @else
                        <span class="ql-rating-text">
                            {{ $isRtl ? 'أضيفي أول تقييم' : 'Donner votre avis' }}
                        </span>
                    @endif
                </a>

                <div class="ql-price-stack">
                    <span class="ql-price pdp-price" id="pdpLivePrice">{{ $formattedPrice }}</span>
                    <span class="ql-price-sub">
                        {{ $pdpFreeShipping
                            ? ($isRtl ? 'التوصيل بالمجان · كيس الحماية مشمول' : 'Livraison offerte · Pochon ADRIN inclus')
                            : ($isRtl ? 'كيس الحماية مشمول · الدفع عند الاستلام' : 'Pochon ADRIN inclus · Paiement à la livraison') }}
                    </span>
                </div>
            </div>

            <!-- 6. Three Crisp, Scannable Quiet-Luxury Value Bullets -->
            <ul class="ql-bullets">
                <li>{{ $isRtl ? 'يتسع لحاسوب 14 بوصة ومستلزماتك اليومية بأناقة' : 'Capacité ordinateur 14" & essentiels quotidiens' }}</li>
                <li>{{ $isRtl ? 'خامة فاخرة ملمس ناعم وإكسسوارات بلون الشامبانيا' : 'Tenue souple structurée · bouclerie ton champagne' }}</li>
                <li>{{ $isRtl ? 'مصممة ومشغولة في سلسلة محدودة داخل مشغلنا بالمغرب' : 'Façonné en série limitée dans notre atelier au Maroc' }}</li>
            </ul>

            <!-- 7. Color Selector + Unified COD Offer Card + Qty & CTA Row -->
            <div class="ql-color-section">
                <div class="ql-color-meta">
                    <span>{{ $isRtl ? 'اللون المختار' : 'Teinte' }} — <strong id="pdpColorName">{{ $defaultVariant?->color?->getName($locale) }}</strong></span>
                </div>
                <div class="ql-swatch-row">
                    @foreach($activeVariants as $variant)
                        @php
                            $vStock = (int) $variant->stock_quantity;
                            $vColor = $variant->color?->getName($locale);
                        @endphp
                        <button
                            type="button"
                            class="ql-swatch {{ $defaultVariant && $defaultVariant->id === $variant->id ? 'active' : '' }} {{ $vStock <= 0 && ! $allowPreorder ? 'is-out' : '' }}"
                            data-pdp-variant="{{ $variant->id }}"
                            data-pdp-color-label="{{ $vColor }}"
                            data-pdp-variant-stock="{{ $vStock }}"
                            data-pdp-variant-image="{{ $variant->variant_image ? $product->imageUrl($variant->variant_image) : '' }}"
                            title="{{ $vColor }}"
                            aria-label="{{ $vColor }}"
                        >
                            <span class="ql-swatch-fill" style="background:{{ $variant->color?->hex_code ?? '#30231F' }}"></span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Structured Quiet-Luxury COD Offer Box -->
            <div class="ql-offer-card">
                <div class="ql-offer-top">
                    <div class="ql-offer-title">
                        <span class="ql-radio-dot"></span>
                        <strong>{{ $isRtl ? 'طلب مباشر · الدفع عند الاستلام' : 'Commande directe · Paiement à la livraison' }}</strong>
                    </div>
                    <strong class="ql-offer-price" id="pdpOfferPrice">{{ $formattedPrice }}</strong>
                </div>
                <div class="ql-offer-pillars">
                    <span class="{{ $pdpFreeShipping ? 'is-free' : '' }}">
                        {{ $pdpFreeShipping ? ($isRtl ? 'التوصيل بالمجان' : 'Livraison offerte') : ($isRtl ? "توصيل ({$pdpShippingDays})" : "Livraison ({$pdpShippingDays})") }}
                    </span>
                    <span>{{ $isRtl ? 'فحص قبل الدفع' : 'Vérification à réception' }}</span>
                    <span>{{ $isRtl ? 'استبدال 7 أيام' : 'Échange 7 jours' }}</span>
                </div>
            </div>

            @if($isPreorderDefault)
                <p class="ql-preorder-line">{{ $preorderNote }}</p>
            @endif

            <!-- Qty Stepper + Full-Width Primary CTA on One Clean Row -->
            <div class="ql-buy-row">
                <div class="ql-qty-box" aria-label="{{ $isRtl ? 'الكمية' : 'Quantité' }}">
                    <button type="button" id="pdpQtyMinus" aria-label="{{ $isRtl ? 'نقصان' : 'Moins' }}">−</button>
                    <span id="pdpQtyVal">1</span>
                    <button type="button" id="pdpQtyPlus" aria-label="{{ $isRtl ? 'زيادة' : 'Plus' }}">+</button>
                </div>

                <button
                    type="button"
                    class="ql-btn-primary"
                    id="pdpBuyNowBtn"
                    data-selected-variant="{{ $defaultVariant?->id }}"
                    data-product-name="{{ $product->localized('name', $locale) }}"
                    data-product-price="{{ $unitPrice }}"
                    data-product-image="{{ $product->imageUrl($product->primary_image) }}"
                    @disabled(! $canBuyDefault || ! $defaultVariant)
                >
                    @if($defaultStock > 0)
                        {{ $isRtl ? "اطلبي الآن · {$formattedPrice}" : "Commander · {$formattedPrice}" }}
                    @elseif($allowPreorder)
                        {{ $isRtl ? "احجزي الآن · {$formattedPrice}" : "Réserver · {$formattedPrice}" }}
                    @else
                        {{ $isRtl ? 'نفد المخزون' : 'Rupture de stock' }}
                    @endif
                </button>
            </div>

            <div class="ql-secondary-actions">
                <button
                    type="button"
                    class="ql-btn-ghost"
                    id="pdpAddBagBtn"
                    data-selected-variant="{{ $defaultVariant?->id }}"
                    @disabled(! $canBuyDefault || ! $defaultVariant)
                >
                    {{ $isPreorderDefault ? ($isRtl ? 'إضافة للحجز' : 'Précommander') : ($isRtl ? 'أضيفي إلى الحقيبة' : 'Ajouter au panier') }}
                </button>
                <a
                    class="ql-btn-ghost"
                    href="https://wa.me/{{ $whatsapp }}?text={{ urlencode('Bonjour ADRIN, je souhaite des renseignements sur ' . $product->name_fr) }}"
                    target="_blank"
                    rel="noopener"
                >
                    {{ $isRtl ? 'استشارة واتساب' : 'Conciergerie WhatsApp' }}
                </a>
            </div>

            <!-- 8. Complimentary Gift Dashed Quiet-Luxury Frame -->
            <div class="ql-gift-card">
                <div class="ql-gift-ico" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
                        <path d="M5 9h14l1 12H4L5 9Z"/><path d="M9 9V6.5a3 3 0 0 1 6 0V9"/>
                    </svg>
                </div>
                <div>
                    <strong>{{ $isRtl ? 'كيس الحماية الفاخر ADRIN مجاناً' : 'Pochon de protection ADRIN offert' }}</strong>
                    <span>{{ $isRtl ? 'تُسلّم كل حقيبة في كيس قطني أنيق يحفظها وجاهز للإهداء.' : 'Chaque pièce est livrée dans son pochon en coton ADRIN, prêt à offrir.' }}</span>
                </div>
            </div>

            <!-- Refined Editorial Accordions -->
            <div class="ql-accordions">
                <details>
                    <summary>
                        <span>{{ $isRtl ? 'التفاصيل والأبعاد' : 'Détails & Dimensions' }}</span>
                        <span class="ql-acc-icon"></span>
                    </summary>
                    <div class="ql-acc-body">
                        <p class="ql-desc-lead">{{ $product->localized('description', $locale) }}</p>
                        <dl class="ql-spec-list">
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
                        <span>{{ $isRtl ? 'التوصيل والدفع عند الاستلام' : 'Livraison & Paiement' }}</span>
                        <span class="ql-acc-icon"></span>
                    </summary>
                    <div class="ql-acc-body">
                        <p>
                            @if($pdpFreeShipping)
                                {{ $isRtl ? "التوصيل بالمجان إلى جميع مدن المغرب ({$pdpShippingDays}). يمكنكِ فحص حقيبتك عند الاستلام قبل الدفع نقداً للموزع، مع إمكانية الاستبدال خلال 7 أيام." : "Livraison offerte partout au Maroc ({$pdpShippingDays}). Réglez en espèces à la réception après vérification de votre colis. Échange facilité sous 7 jours." }}
                            @else
                                {{ $isRtl ? "توصيل سريع إلى جميع مدن المغرب ({$pdpShippingDays}). الدفع نقداً عند الاستلام بعد فحص الطرد، مع إمكانية الاستبدال خلال 7 أيام." : "Expédition rapide partout au Maroc ({$pdpShippingDays}). Paiement en espèces à la livraison après vérification du colis. Échange facilité sous 7 jours." }}
                            @endif
                        </p>
                    </div>
                </details>

                <details>
                    <summary>
                        <span>{{ $isRtl ? 'العناية ومشغل الدار' : 'Entretien & Savoir-faire' }}</span>
                        <span class="ql-acc-icon"></span>
                    </summary>
                    <div class="ql-acc-body">
                        <p>{{ $product->localized('functional_details', $locale) }} {{ $product->localized('care', $locale) }}</p>
                    </div>
                </details>
            </div>
        </div>
    </div>
</section>

<!-- Quiet Luxury Approved Customer Reviews & Moderated Submission -->
<section class="ql-reviews-section section-sand" id="pdpReviews">
    <div class="container ql-reviews-container">
        <div class="ql-reviews-head">
            <div>
                <span class="section-index">{{ $isRtl ? 'آراء زبونات الدار' : 'AVIS CLIENTES' }}</span>
                <h2 class="editorial-h2" style="margin-bottom:0.35rem;">
                    {{ $reviewsCount > 0
                        ? ($isRtl ? "تقييمات موثّقة ({$reviewsCount})" : "Témoignages ({$reviewsCount})")
                        : ($isRtl ? 'شاركي تجربتكِ مع ADRIN' : 'Partagez votre expérience ADRIN') }}
                </h2>
                @if($reviewsCount > 0)
                    <div class="ql-reviews-summary">
                        <span class="ql-stars">
                            @for($s = 1; $s <= 5; $s++)
                                <span class="{{ $s <= round($avgRating) ? 'is-filled' : '' }}">★</span>
                            @endfor
                        </span>
                        <strong>{{ number_format($avgRating, 1) }} / 5</strong>
                    </div>
                @endif
            </div>
            <button type="button" class="ql-btn-ghost ql-write-review-btn" id="toggleReviewFormBtn">
                {{ $isRtl ? 'أضيفي تقييمكِ' : 'Écrire un avis' }}
            </button>
        </div>

        <!-- Moderated Review Form (Published only after Admin Approval) -->
        <form id="pdpReviewForm" class="ql-review-form" hidden>
            <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true" />

            <div class="ql-rf-rating">
                <label>{{ $isRtl ? 'تقييمكِ للحقيبة *' : 'Votre note *' }}</label>
                <div class="ql-star-picker" id="reviewStarPicker" data-selected="5">
                    @for($s = 1; $s <= 5; $s++)
                        <button type="button" class="ql-star-btn active" data-star-val="{{ $s }}" aria-label="{{ $s }} / 5">★</button>
                    @endfor
                </div>
                <input type="hidden" id="reviewRatingInput" value="5" />
            </div>

            <div class="ql-rf-grid">
                <label>
                    <span>{{ $isRtl ? 'الاسم *' : 'Votre nom *' }}</span>
                    <input type="text" id="reviewNameInput" required placeholder="{{ $isRtl ? 'مثال: سلمى ب.' : 'Ex : Salma B.' }}" />
                </label>
                <label>
                    <span>{{ $isRtl ? 'المدينة (اختياري)' : 'Ville (optionnel)' }}</span>
                    <input type="text" id="reviewCityInput" placeholder="{{ $isRtl ? 'الدار البيضاء، الرباط...' : 'Casablanca, Rabat...' }}" />
                </label>
            </div>

            <label class="ql-rf-full">
                <span>{{ $isRtl ? 'تعليقكِ *' : 'Votre avis *' }}</span>
                <textarea id="reviewCommentInput" rows="3" required minlength="6" placeholder="{{ $isRtl ? 'شاركي رأيكِ في الخامة، الحجم، وجودة التوصيل...' : 'Partagez votre ressenti sur les finitions, la capacité, la livraison...' }}"></textarea>
            </label>

            <div id="reviewFormFeedback" class="ql-rf-feedback" hidden></div>

            <div class="ql-rf-foot">
                <span class="ql-rf-note">{{ $isRtl ? 'يُراجع التقييم ويُنشر بعد الموافقة لضمان المصداقية.' : 'Les avis sont publiés après validation par notre équipe.' }}</span>
                <button type="submit" class="ql-btn-primary ql-rf-submit" id="reviewSubmitBtn">
                    {{ $isRtl ? 'إرسال التقييم' : 'Envoyer mon avis' }}
                </button>
            </div>
        </form>

        <!-- Approved Reviews List -->
        @if($reviewsCount > 0)
            <div class="ql-reviews-grid">
                @foreach($approvedReviews as $rev)
                    <article class="ql-review-card">
                        <div class="ql-rev-top">
                            <span class="ql-stars">
                                @for($s = 1; $s <= 5; $s++)
                                    <span class="{{ $s <= (int) $rev->rating ? 'is-filled' : '' }}">★</span>
                                @endfor
                            </span>
                            @if($rev->is_verified)
                                <span class="ql-verified-tag">✓ {{ $isRtl ? 'شراء موثّق' : 'Achat vérifié' }}</span>
                            @endif
                        </div>
                        <p class="ql-rev-comment">« {{ $rev->comment }} »</p>
                        <div class="ql-rev-author">
                            <strong>{{ $rev->customer_name }}</strong>
                            @if($rev->city)
                                <span>· {{ $rev->city }}</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="ql-reviews-empty">
                {{ $isRtl ? 'لا توجد تقييمات منشورة بعد لهذا التصميم. كوني أول من يشارك تجربته!' : 'Aucun avis publié pour le moment. Soyez la première à partager votre expérience.' }}
            </p>
        @endif
    </div>
</section>

<!-- Editorial Atelier Story -->
<section class="pdp-story section-ivory">
    <div class="container pdp-story-grid">
        <div>
            <span class="section-index">{{ $isRtl ? 'قصة التصميم' : 'L’HISTOIRE DU VOLUME' }}</span>
            <h2 class="editorial-h2">{{ $isRtl ? 'مصممة لتدوم، مشغولة في المغرب.' : 'Pensé pour durer, façonné au Maroc.' }}</h2>
            <p class="editorial-body">{{ $product->localized('story', $locale) }}</p>
        </div>
        <div style="aspect-ratio:4/3;overflow:hidden;">
            <img src="{{ asset('images/adrin/adrin-atelier.jpg') }}" alt="Atelier ADRIN" class="espresso-grade" style="width:100%;height:100%;object-fit:cover;" loading="lazy" />
        </div>
    </div>
</section>

<!-- Related Products -->
<section class="pdp-related section-sand">
    <div class="container">
        <div class="editorial-head-row">
            <div>
                <span class="section-index">{{ $isRtl ? 'اكتشفي أيضاً' : 'CONTINUITÉ' }}</span>
                <h2 class="editorial-h2">{{ $isRtl ? 'تصاميم أخرى من ADRIN' : 'Autres volumes ADRIN' }}</h2>
            </div>
        </div>
        <div class="signature-grid">
            @foreach($related as $rel)
                @include('storefront._product-card', ['product' => $rel])
            @endforeach
        </div>
    </div>
</section>

<!-- Mobile Sticky Purchase Bar -->
<div class="pdp-mobile-sticky" id="pdpMobileSticky">
    <div class="sticky-price-col">
        <span>{{ $product->localized('name', $locale) }} · <em id="stickyColorLabel">{{ $defaultVariant?->color?->getName($locale) }}</em></span>
        <strong id="stickyPdpPrice">{{ $formattedPrice }}</strong>
    </div>
    <button type="button" class="btn-editorial btn-espresso" id="stickyPdpBuyBtn" @disabled(! $canBuyDefault || ! $defaultVariant)>
        @if($defaultStock > 0)
            {{ $isRtl ? 'اطلبي الآن' : 'Commander' }}
        @elseif($allowPreorder)
            {{ $isRtl ? 'احجزي الآن' : 'Réserver' }}
        @else
            {{ $isRtl ? 'نفد المخزون' : 'Rupture' }}
        @endif
    </button>
</div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', () => {
    window.adrinTrack('ViewContent', {
      content_ids: [@json($product->slug)],
      content_name: @json($product->name_fr),
      content_type: 'product',
      value: {{ $unitPrice }},
    });
  });
</script>
@endpush
