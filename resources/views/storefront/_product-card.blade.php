@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $activeVariants = $product->variants->where('is_active', true)->values();
    $defaultVariant = $activeVariants->firstWhere('stock_quantity', '>', 0) ?? $activeVariants->first();
    $inStock = $product->in_stock;
@endphp
<article class="product-tile" data-line="{{ $product->collection?->slug }}" data-product-card="{{ $product->id }}">
    <div class="tile-media">
        <a href="{{ route('product.show', $product->slug) }}" aria-label="{{ $product->localized('name', $locale) }}">
            <img src="{{ $product->imageUrl($product->primary_image) }}" alt="{{ $product->localized('name', $locale) }}" class="img-primary" loading="lazy" />
            <img src="{{ $product->imageUrl($product->secondary_image ?: $product->primary_image) }}" alt="{{ $product->localized('name', $locale) }}" class="img-secondary" loading="lazy" />
        </a>
        <span class="tile-avail {{ $inStock ? '' : 'out' }}">
            {{ $inStock ? ($isRtl ? 'متوفر' : 'Disponible') : ($isRtl ? 'قريباً' : 'Bientôt') }}
        </span>
    </div>

    <div class="tile-head">
        <h3 class="tile-name">
            <a href="{{ route('product.show', $product->slug) }}">{{ $product->localized('name', $locale) }}</a>
        </h3>
        <span class="tile-price">{{ number_format((float) $product->price, 0, ',', ' ') }} MAD</span>
    </div>
    <p class="tile-sub">{{ $product->localized('subtitle', $locale) }}</p>

    <div class="tile-swatches">
        @foreach($activeVariants as $variant)
            <button
                type="button"
                class="swatch-dot {{ $defaultVariant && $defaultVariant->id === $variant->id ? 'active' : '' }}"
                style="background:{{ $variant->color?->hex_code ?? '#30231F' }}"
                title="{{ $variant->color?->getName($locale) }}"
                data-card-variant="{{ $variant->id }}"
                data-variant-stock="{{ $variant->stock_quantity }}"
                aria-label="{{ $variant->color?->getName($locale) }}"
            ></button>
        @endforeach
    </div>

    <div class="tile-cro-actions">
        <button
            type="button"
            class="tile-add-btn"
            data-add-variant="{{ $defaultVariant?->id }}"
            data-product-name="{{ $product->localized('name', $locale) }}"
            data-product-price="{{ (float) $product->price }}"
            @if(! $inStock || ! $defaultVariant) disabled @endif
        >
            {{ $inStock ? ($isRtl ? '+ أضيفي للسلة' : '+ Panier') : ($isRtl ? 'قريباً' : 'Bientôt') }}
        </button>
        <a href="{{ route('product.show', $product->slug) }}" class="tile-pdp-btn">
            {{ $isRtl ? 'التفاصيل' : 'Détails' }}
        </a>
    </div>
</article>
