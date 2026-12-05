@extends('layouts.storefront')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $activeVariants = $product->variants->where('is_active', true)->values();
    $defaultVariant = $activeVariants->firstWhere('stock_quantity', '>', 0) ?? $activeVariants->first();
    $gallery = $product->gallery_images ?: array_values(array_filter([$product->primary_image, $product->secondary_image]));
    $whatsapp = preg_replace('/[^0-9]/', '', \App\Models\StoreSetting::getValue('whatsapp_number', '212600000000'));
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
            'availability' => $product->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder',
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

<section class="pdp-main section-ivory">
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
            <span class="section-index">{{ strtoupper($product->collection?->name_fr ?? 'SIGNATURE') }} · ADRIN</span>
            <h1 class="editorial-h2">{{ $product->localized('name', $locale) }}</h1>

            <div class="pdp-price-row">
                <span class="pdp-price" id="pdpLivePrice">{{ number_format((float) $product->price, 0, ',', ' ') }} MAD</span>
                <span class="pdp-stock-tag" id="pdpStockTag">
                    {{ $product->in_stock ? ($isRtl ? 'متوفر · شحن خلال 24 ساعة' : 'En stock · Expédié sous 24h') : ($isRtl ? 'قريباً في المشغل' : 'Bientôt disponible') }}
                </span>
            </div>

            <p class="editorial-body">{{ $product->localized('description', $locale) }}</p>

            <!-- Color Swatch Selector -->
            <div class="pdp-color-block">
                <span class="pdp-color-label">
                    {{ $isRtl ? 'اللون المختار:' : 'Teinte sélectionnée :' }}
                    <strong id="pdpColorName">{{ $defaultVariant?->color?->getName($locale) }}</strong>
                </span>
                <div class="tile-swatches">
                    @foreach($activeVariants as $variant)
                        <button
                            type="button"
                            class="swatch-dot {{ $defaultVariant && $defaultVariant->id === $variant->id ? 'active' : '' }}"
                            style="background:{{ $variant->color?->hex_code ?? '#30231F' }};width:22px;height:22px;"
                            data-pdp-variant="{{ $variant->id }}"
                            data-pdp-color-label="{{ $variant->color?->getName($locale) }}"
                            data-pdp-variant-stock="{{ $variant->stock_quantity }}"
                            title="{{ $variant->color?->getName($locale) }}"
                        ></button>
                    @endforeach
                </div>
            </div>

            <!-- High-Conversion Benefit Chips -->
            <div class="pdp-benefit-pills">
                <span>✦ {{ $isRtl ? 'حاسوب 14 بوصة' : 'Ordinateur 14"' }}</span>
                <span>✦ {{ $isRtl ? 'سحاب آمن' : 'Zip sécurisé' }}</span>
                <span>✦ {{ $isRtl ? 'وزن خفيف' : 'Ultra-léger' }}</span>
                <span>✦ {{ $isRtl ? 'مشغل المغرب' : 'Atelier Maroc' }}</span>
            </div>

            <!-- Zero-Risk Dispatch Banner -->
            <div class="pdp-dispatch-strip">
                <span class="pulse-dot"></span>
                <span>
                    @if($isRtl)
                        <strong>شحن خلال 24 ساعة</strong> · توصيل 24–72 ساعة بالمغرب · <strong>0 MAD مقدماً</strong>
                    @else
                        <strong>Expédié sous 24h</strong> · Livraison 24–72h au Maroc · <strong>0 MAD à avancer</strong>
                    @endif
                </span>
            </div>

            <!-- Primary COD CTA + Secondary Bag & WhatsApp -->
            <div class="pdp-cta-stack">
                <button
                    type="button"
                    class="btn-editorial btn-espresso btn-full btn-cod-hero"
                    id="pdpBuyNowBtn"
                    data-selected-variant="{{ $defaultVariant?->id }}"
                    data-product-name="{{ $product->localized('name', $locale) }}"
                    data-product-price="{{ (float) $product->price }}"
                    @disabled(! $product->in_stock || ! $defaultVariant)
                >
                    {{ $product->in_stock ? ($isRtl ? 'اطلبي الآن · الدفع عند الاستلام' : 'Commander maintenant · Paiement à la livraison') : ($isRtl ? 'قريباً' : 'Bientôt disponible') }}
                </button>

                <div class="pdp-secondary-row">
                    <button
                        type="button"
                        class="btn-editorial btn-outline-dark"
                        id="pdpAddBagBtn"
                        data-selected-variant="{{ $defaultVariant?->id }}"
                        @disabled(! $product->in_stock || ! $defaultVariant)
                    >
                        {{ $isRtl ? 'أضيفي للسلة' : 'Ajouter au panier' }}
                    </button>
                    <a
                        class="pdp-whatsapp-link"
                        href="https://wa.me/{{ $whatsapp }}?text={{ urlencode('Bonjour ADRIN, je souhaite des renseignements sur ' . $product->name_fr) }}"
                        target="_blank"
                        rel="noopener"
                    >
                        {{ $isRtl ? 'واتساب مباشر' : 'WhatsApp Conciergerie' }}
                    </a>
                </div>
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
        <span>{{ $product->localized('name', $locale) }}</span>
        <strong>{{ number_format((float) $product->price, 0, ',', ' ') }} MAD</strong>
    </div>
    <button type="button" class="btn-editorial btn-espresso" id="stickyPdpBuyBtn" @disabled(! $product->in_stock || ! $defaultVariant)>
        {{ $isRtl ? 'اطلبي الآن' : 'Commander' }}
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
