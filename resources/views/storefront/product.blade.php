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
    $formattedPrice = number_format((float) $product->price, 0, ',', ' ') . ' MAD';
    $pdpShipping = \App\Models\ShippingZone::resolveForCity(null);
    $pdpFreeShipping = (bool) ($pdpShipping['is_free'] ?? false);
    $pdpShippingDays = $pdpShipping['estimated_days'] ?? '24–72h';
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
            'price' => number_format((float) $product->price, 2, '.', ''),
            'availability' => $product->in_stock
                ? 'https://schema.org/InStock'
                : ($allowPreorder ? 'https://schema.org/PreOrder' : 'https://schema.org/OutOfStock'),
        ],
    ];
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
    data-formatted-price="{{ $formattedPrice }}"
>
    <div class="container pdp-grid ql-pdp-grid">
        <!-- 1. Pure Architectural Editorial Gallery (Photos First, Zero Clutter) -->
        <div class="ql-gallery-wrap">
            <div class="pdp-gallery ql-gallery" id="pdpGallery" data-gallery-count="{{ count($galleryUrls) }}">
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

            @if(count($galleryUrls) > 1)
                <div class="ql-progress-bars" id="pdpMobileDots">
                    @foreach($galleryUrls as $idx => $url)
                        <button type="button" class="ql-bar {{ $idx === 0 ? 'active' : '' }}" data-pdp-dot="{{ $idx }}" aria-label="Photo {{ $idx + 1 }}"></button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- 2. Poised Quiet-Luxury Product Details (Directly After Photo on Mobile) -->
        <div class="pdp-info-sticky ql-info">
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

            <div class="ql-title-price">
                <h1 class="ql-title">{{ $product->localized('name', $locale) }}</h1>
                <span class="ql-price pdp-price" id="pdpLivePrice">{{ $formattedPrice }}</span>
            </div>

            <!-- Minimalist Color Swatches (No Cluttered Stock Numbers) -->
            <div class="ql-color-section">
                <div class="ql-color-meta">
                    <span>{{ $isRtl ? 'اللون' : 'Teinte' }} — <strong id="pdpColorName">{{ $defaultVariant?->color?->getName($locale) }}</strong></span>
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

            @if($isPreorderDefault)
                <p class="ql-preorder-line">{{ $preorderNote }}</p>
            @endif

            <!-- Architectural Primary & Secondary CTAs -->
            <div class="ql-cta-group">
                <button
                    type="button"
                    class="ql-btn-primary"
                    id="pdpBuyNowBtn"
                    data-selected-variant="{{ $defaultVariant?->id }}"
                    data-product-name="{{ $product->localized('name', $locale) }}"
                    data-product-price="{{ (float) $product->price }}"
                    data-product-image="{{ $product->imageUrl($product->primary_image) }}"
                    @disabled(! $canBuyDefault || ! $defaultVariant)
                >
                    @if($defaultStock > 0)
                        {{ $isRtl ? 'اطلبي الآن · الدفع عند الاستلام' : 'Commander · Paiement à la livraison' }}
                    @elseif($allowPreorder)
                        {{ $isRtl ? 'احجزي الآن · الدفع عند الاستلام' : 'Réserver · Paiement à la livraison' }}
                    @else
                        {{ $isRtl ? 'نفد المخزون' : 'Rupture de stock' }}
                    @endif
                </button>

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
            </div>

            <!-- Quiet Luxury Hairline Reassurance Line (Zero Clutter) -->
            <div class="ql-promises">
                @if($pdpFreeShipping)
                    <span class="ql-promise-free">{{ $isRtl ? 'التوصيل بالمجان' : 'Livraison offerte' }}</span>
                    <span class="ql-sep">·</span>
                @endif
                <span>{{ $isRtl ? 'الدفع عند الاستلام' : 'Paiement à la réception' }}</span>
                <span class="ql-sep">·</span>
                <span>{{ $isRtl ? 'فحص قبل الدفع' : 'Vérification du colis' }}</span>
                <span class="ql-sep">·</span>
                <span>{{ $isRtl ? 'كيس حماية مجاني' : 'Pochon ADRIN offert' }}</span>
            </div>

            <!-- Refined Editorial Accordions (Polène / Céline Standard) -->
            <div class="ql-accordions">
                <details open>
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

<!-- Editorial Atelier Story -->
<section class="pdp-story section-sand">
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
<section class="pdp-related section-ivory">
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
        <strong>{{ $formattedPrice }}</strong>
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
      value: {{ (float) $product->price }},
    });
  });
</script>
@endpush
