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
    $whatsapp = preg_replace('/[^0-9]/', '', \App\Models\StoreSetting::getValue('whatsapp_number', '212600000000'));
    $formattedPrice = number_format((float) $product->price, 0, ',', ' ') . ' MAD';
    $recentViews = \App\Models\PageVisit::where('product_id', $product->id)
        ->where('created_at', '>=', now()->subDay())
        ->count();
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
    <a href="{{ route('home') }}">{{ $isRtl ? 'الرئيسية' : 'Accueil' }}</a> /
    <a href="{{ route('collection.index') }}">{{ $isRtl ? 'المجموعات' : 'Collections' }}</a> /
    <span>{{ $product->localized('name', $locale) }}</span>
</div>

<section class="pdp-main section-ivory" id="pdpRoot"
    data-allow-preorder="{{ $allowPreorder ? '1' : '0' }}"
    data-preorder-note="{{ e($preorderNote) }}"
    data-total-stock="{{ $totalStock }}"
    data-formatted-price="{{ $formattedPrice }}"
>
    <div class="container pdp-grid">
        <div class="pdp-gallery">
            <div class="pdp-thumbs">
                @foreach($gallery as $idx => $imgPath)
                    @php $url = $product->imageUrl($imgPath); @endphp
                    <button type="button" class="pdp-thumb {{ $idx === 0 ? 'active' : '' }}" data-pdp-thumb="{{ $url }}">
                        <img src="{{ $url }}" alt="{{ $product->localized('name', $locale) }} {{ $idx + 1 }}" />
                    </button>
                @endforeach
            </div>
            <div class="pdp-main-stage" id="pdpMainStage" data-zoom-src="{{ $product->imageUrl($product->primary_image) }}">
                <img src="{{ $product->imageUrl($product->primary_image) }}" alt="{{ $product->localized('name', $locale) }}" id="pdpMainImg" />
                <span class="zoom-hint">{{ $isRtl ? 'تكبير +' : 'Agrandir +' }}</span>
            </div>
        </div>

        <div class="pdp-info-sticky">
            <div class="pdp-kicker-row">
                <span class="section-index" style="margin-bottom:0;">{{ strtoupper($product->collection?->name_fr ?? 'SIGNATURE') }} · ADRIN</span>
                <span class="pdp-total-stock-pill">
                    @if($totalStock > 0)
                        {{ $isRtl ? "المخزون الإجمالي: {$totalStock} قطعة" : "Stock total : {$totalStock} pièce(s)" }}
                    @elseif($allowPreorder)
                        {{ $isRtl ? 'متاح للحجز المسبق' : 'Ouvert à la réservation' }}
                    @else
                        {{ $isRtl ? 'نفد المخزون' : 'Rupture de stock' }}
                    @endif
                </span>
            </div>

            <h1 class="editorial-h2 pdp-title-tight">{{ $product->localized('name', $locale) }}</h1>

            <div class="pdp-price-row">
                <span class="pdp-price" id="pdpLivePrice">{{ $formattedPrice }}</span>
                <span class="pdp-stock-tag {{ $defaultStock <= 0 ? ($allowPreorder ? 'tag-preorder' : 'tag-out') : ($defaultStock <= 5 ? 'tag-low' : 'tag-ok') }}" id="pdpStockTag">
                    @if($defaultStock > 0)
                        {{ $isRtl ? "متوفر ({$defaultStock} قطعة)" : "En stock · {$defaultStock} pièce(s)" }}
                    @elseif($allowPreorder)
                        {{ $isRtl ? 'متاح للحجز' : 'Sur réservation' }}
                    @else
                        {{ $isRtl ? 'نفد المخزون' : 'Rupture de stock' }}
                    @endif
                </span>
            </div>

            <p class="editorial-body pdp-desc-tight">{{ $product->localized('description', $locale) }}</p>

            <!-- Color & Per-Variant Stock Selector -->
            <div class="pdp-color-block">
                <div class="pdp-color-header">
                    <span class="pdp-color-label" style="margin:0;">
                        {{ $isRtl ? 'اختاري اللون:' : 'Teinte sélectionnée :' }}
                        <strong id="pdpColorName">{{ $defaultVariant?->color?->getName($locale) }}</strong>
                    </span>
                    <span class="pdp-variant-qty-hint" id="pdpVariantQtyHint">
                        @if($defaultStock > 0)
                            {{ $isRtl ? "{$defaultStock} متوفرة" : "{$defaultStock} disponible(s)" }}
                        @elseif($allowPreorder)
                            {{ $isRtl ? 'حجز مسبق' : 'Réservation' }}
                        @else
                            {{ $isRtl ? 'نفدت' : 'Épuisé' }}
                        @endif
                    </span>
                </div>

                <div class="pdp-variant-cards">
                    @foreach($activeVariants as $variant)
                        @php
                            $vStock = (int) $variant->stock_quantity;
                            $vColor = $variant->color?->getName($locale);
                        @endphp
                        <button
                            type="button"
                            class="pdp-variant-pill {{ $defaultVariant && $defaultVariant->id === $variant->id ? 'active' : '' }} {{ $vStock <= 0 && ! $allowPreorder ? 'is-out' : '' }}"
                            data-pdp-variant="{{ $variant->id }}"
                            data-pdp-color-label="{{ $vColor }}"
                            data-pdp-variant-stock="{{ $vStock }}"
                            title="{{ $vColor }}"
                        >
                            <span class="v-dot" style="background:{{ $variant->color?->hex_code ?? '#30231F' }}"></span>
                            <span class="v-name">{{ $vColor }}</span>
                            <span class="v-stock">
                                @if($vStock > 0)
                                    {{ $vStock }}
                                @elseif($allowPreorder)
                                    {{ $isRtl ? 'حجز' : 'Rés.' }}
                                @else
                                    0
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Authentic Luxury FOMO & Stock Urgency Indicator -->
            <div class="pdp-fomo-box {{ $defaultStock <= 0 ? ($allowPreorder ? 'is-preorder' : 'is-out') : ($defaultStock <= 6 ? 'is-urgent' : '') }}" id="pdpFomoBox">
                <div class="fomo-head">
                    <span class="pulse-dot {{ $defaultStock <= 0 && ! $allowPreorder ? 'dot-muted' : ($defaultStock <= 6 && $defaultStock > 0 ? 'dot-amber' : '') }}" id="pdpFomoDot"></span>
                    <span id="pdpFomoText">
                        @if($defaultStock > 0 && $defaultStock <= 6)
                            {!! $isRtl ? "<strong>سلسلة محدودة</strong> · بقيت {$defaultStock} قطع فقط بهذا اللون" : "<strong>Série limitée atelier</strong> · Plus que <strong>{$defaultStock} pièce(s)</strong> dans cette teinte" !!}
                        @elseif($defaultStock > 6)
                            {!! $isRtl ? "<strong>متوفر للشحن الفوري</strong> · {$defaultStock} قطعة متاحة ({$recentViews} مشاهدة اليوم)" : "<strong>Prêt à expédier sous 24h</strong> · {$defaultStock} pièces disponibles en atelier" !!}
                        @elseif($allowPreorder)
                            {!! $isRtl ? "<strong>الحجز المسبق مفتوح</strong> · {$preorderNote}" : "<strong>Réservation ouverte</strong> · {$preorderNote}" !!}
                        @else
                            {!! $isRtl ? "<strong>نفد المخزون</strong> · هذه القطعة غير متوفرة حالياً" : "<strong>Rupture de stock</strong> · Cette teinte est momentanément épuisée" !!}
                        @endif
                    </span>
                </div>
                @if($defaultStock > 0)
                    @php $barPct = min(100, max(14, round(($defaultStock / 20) * 100))); @endphp
                    <div class="fomo-track" id="pdpFomoTrack">
                        <div class="fomo-fill" id="pdpFomoFill" style="width: {{ $barPct }}%;"></div>
                    </div>
                @else
                    <div class="fomo-track" id="pdpFomoTrack" hidden>
                        <div class="fomo-fill" id="pdpFomoFill" style="width: 0%;"></div>
                    </div>
                @endif
            </div>

            <!-- Upgraded High-Conversion CTA Buttons -->
            <div class="pdp-cta-stack">
                <button
                    type="button"
                    class="btn-editorial btn-espresso btn-full btn-cod-hero {{ $canBuyDefault ? 'btn-shimmer' : '' }}"
                    id="pdpBuyNowBtn"
                    data-selected-variant="{{ $defaultVariant?->id }}"
                    data-product-name="{{ $product->localized('name', $locale) }}"
                    data-product-price="{{ (float) $product->price }}"
                    data-product-image="{{ $product->imageUrl($product->primary_image) }}"
                    @disabled(! $canBuyDefault || ! $defaultVariant)
                >
                    @if($defaultStock > 0)
                        {{ $isRtl ? "اطلبي الآن · {$formattedPrice} (الدفع عند الاستلام)" : "Commander maintenant · {$formattedPrice}" }}
                    @elseif($allowPreorder)
                        {{ $isRtl ? "احجزي الآن · {$formattedPrice} (الدفع عند الاستلام)" : "Réserver maintenant · {$formattedPrice}" }}
                    @else
                        {{ $isRtl ? 'نفد المخزون' : 'Rupture de stock' }}
                    @endif
                </button>

                <div class="pdp-secondary-row">
                    <button
                        type="button"
                        class="btn-editorial btn-outline-dark btn-bag-secondary"
                        id="pdpAddBagBtn"
                        data-selected-variant="{{ $defaultVariant?->id }}"
                        @disabled(! $canBuyDefault || ! $defaultVariant)
                    >
                        {{ $isPreorderDefault ? ($isRtl ? '+ إضافة للحجز' : '+ Précommander') : ($isRtl ? '+ أضيفي للسلة' : '+ Ajouter au panier') }}
                    </button>
                    <a
                        class="pdp-whatsapp-link btn-wa-luxury"
                        href="https://wa.me/{{ $whatsapp }}?text={{ urlencode('Bonjour ADRIN, je souhaite des renseignements sur ' . $product->name_fr) }}"
                        target="_blank"
                        rel="noopener"
                    >
                        <span class="wa-dot"></span>
                        <span>{{ $isRtl ? 'استشارة واتساب' : 'WhatsApp Conciergerie' }}</span>
                    </a>
                </div>
            </div>

            <!-- High-Conversion Benefit Chips -->
            <div class="pdp-benefit-pills">
                <span>✦ {{ $isRtl ? 'حاسوب 14 بوصة' : 'Ordinateur 14"' }}</span>
                <span>✦ {{ $isRtl ? 'سحاب آمن' : 'Zip sécurisé' }}</span>
                <span>✦ {{ $isRtl ? '0 MAD مقدماً' : '0 MAD à avancer' }}</span>
                <span>✦ {{ $isRtl ? 'مشغل المغرب' : 'Atelier Maroc' }}</span>
            </div>

            <!-- Buyer Psychology Risk-Reversal Trust Grid -->
            <div class="pdp-trust-grid">
                <div><strong>✓ {{ $isRtl ? 'الدفع عند الاستلام' : 'Paiement à la réception' }}</strong><span>{{ $isRtl ? 'نقداً مباشرة عند التوصيل.' : 'Réglez en espèces au livreur.' }}</span></div>
                <div><strong>✓ {{ $isRtl ? 'التحقق من الطرد' : 'Vérification du colis' }}</strong><span>{{ $isRtl ? 'تفحصي حقيبتك عند الوصول.' : 'Contrôlez votre pièce à l’arrivée.' }}</span></div>
                <div><strong>✓ {{ $isRtl ? 'استبدال خلال 7 أيام' : 'Échange sous 7 jours' }}</strong><span>{{ $isRtl ? 'خدمة عملاء سريعة بالمغرب.' : 'Service client réactif au Maroc.' }}</span></div>
                <div><strong>✓ {{ $isRtl ? 'كيس حماية مجاني' : 'Pochon ADRIN offert' }}</strong><span>{{ $isRtl ? 'تغليف أنيق جاهز للإهداء.' : 'Emballage soigné prêt à offrir.' }}</span></div>
            </div>

            <!-- Visible Scannable 2x2 Specifications -->
            <div class="pdp-spec-grid">
                <div class="pdp-spec-card">
                    <strong>{{ $isRtl ? 'الأبعاد والوزن' : 'Dimensions & Poids' }}</strong>
                    <span>{{ $product->localized('dimensions', $locale) }}</span>
                </div>
                <div class="pdp-spec-card">
                    <strong>{{ $isRtl ? 'الخامات' : 'Matières' }}</strong>
                    <span>{{ $product->localized('materials', $locale) }}</span>
                </div>
                <div class="pdp-spec-card">
                    <strong>{{ $isRtl ? 'التنظيم الداخلي' : 'Organisation intérieure' }}</strong>
                    <span>{{ $product->localized('interior', $locale) }}</span>
                </div>
                <div class="pdp-spec-card">
                    <strong>{{ $isRtl ? 'التفاصيل والعناية' : 'Détails & Entretien' }}</strong>
                    <span>{{ $product->localized('functional_details', $locale) }} {{ $product->localized('care', $locale) }}</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Compact Editorial Story -->
<section class="pdp-story section-sand">
    <div class="container pdp-story-grid">
        <div>
            <span class="section-index">{{ $isRtl ? 'قصة التصميم' : 'L’HISTOIRE DU VOLUME' }}</span>
            <h2 class="editorial-h2">{{ $isRtl ? 'مصممة لتدوم، مشغولة في المغرب.' : 'Pensé pour durer, façonné au Maroc.' }}</h2>
            <p class="editorial-body">{{ $product->localized('story', $locale) }}</p>
        </div>
        <div style="aspect-ratio:4/3;overflow:hidden;">
            <img src="{{ asset('images/adrin/adrin-atelier.jpg') }}" alt="Atelier ADRIN" class="espresso-grade" style="width:100%;height:100%;object-fit:cover;" />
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
