@extends('layouts.storefront')

@section('title', 'Collections — ADRIN')

@section('content')
@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
@endphp
<section class="collection-banner section-espresso">
    <div class="container">
        <span class="section-index light">{{ $isRtl ? 'الكتالوج' : 'CATALOGUE' }}</span>
        <h1 class="editorial-h1 light">{{ $isRtl ? 'المجموعة النحتية' : 'Collection Sculpturale' }}</h1>
        <p class="editorial-body light">{{ $isRtl ? 'تصاميم معاصرة متوازنة بين الحضور النحتي والعملية اليومية.' : 'Des expressions contemporaines du volume, pensées pour l’équilibre entre allure et usage quotidien.' }}</p>
    </div>
</section>

<section class="collection-workspace section-ivory">
    <div class="container">
        <form method="GET" action="{{ route('collection.index') }}" class="collection-toolbar">
            <div class="filter-group">
                <a href="{{ route('collection.index') }}" class="filter-chip {{ !request('line') || request('line') === 'all' ? 'active' : '' }}">{{ $isRtl ? 'الكل' : 'Tout voir' }}</a>
                @foreach($collections as $col)
                    <a href="{{ route('collection.index', array_merge(request()->except('line'), ['line' => $col->slug])) }}"
                       class="filter-chip {{ request('line') === $col->slug ? 'active' : '' }}">
                        {{ $col->getName($locale) }}
                    </a>
                @endforeach
            </div>

            <div class="filter-controls-right">
                <div class="swatch-filter-bar">
                    <a href="{{ route('collection.index', request()->except('color')) }}" class="color-pill {{ !request('color') ? 'active' : '' }}">{{ $isRtl ? 'كل الألوان' : 'Toutes teintes' }}</a>
                    @foreach($colors as $color)
                        <a href="{{ route('collection.index', array_merge(request()->except('color'), ['color' => $color->id])) }}"
                           class="color-dot-btn {{ (string) request('color') === (string) $color->id ? 'active' : '' }}"
                           style="--dot:{{ $color->hex_code }}"
                           title="{{ $color->getName($locale) }}"></a>
                    @endforeach
                </div>

                <label class="avail-toggle">
                    <input type="checkbox" name="available" value="1" {{ request()->boolean('available') ? 'checked' : '' }} onchange="this.form.submit()" />
                    <span>{{ $isRtl ? 'المتوفر فقط' : 'En stock uniquement' }}</span>
                </label>

                @if(request('line'))<input type="hidden" name="line" value="{{ request('line') }}" />@endif
                @if(request('color'))<input type="hidden" name="color" value="{{ request('color') }}" />@endif

                <select name="price" class="editorial-select" onchange="this.form.submit()">
                    <option value="all">{{ $isRtl ? 'كل الأسعار' : 'Tous les prix' }}</option>
                    <option value="under-1450" {{ request('price') === 'under-1450' ? 'selected' : '' }}>{{ $isRtl ? 'أقل من 1450 MAD' : 'Moins de 1 450 MAD' }}</option>
                    <option value="1450-plus" {{ request('price') === '1450-plus' ? 'selected' : '' }}>{{ $isRtl ? '1450 MAD فأكثر' : '1 450 MAD et plus' }}</option>
                </select>

                <select name="sort" class="editorial-select" onchange="this.form.submit()">
                    <option value="featured">{{ $isRtl ? 'اختيار ADRIN' : 'Sélection ADRIN' }}</option>
                    <option value="price-asc" {{ request('sort') === 'price-asc' ? 'selected' : '' }}>{{ $isRtl ? 'الأقل سعراً' : 'Prix croissant' }}</option>
                    <option value="price-desc" {{ request('sort') === 'price-desc' ? 'selected' : '' }}>{{ $isRtl ? 'الأعلى سعراً' : 'Prix décroissant' }}</option>
                </select>
            </div>
        </form>

        <div class="collection-count-line">{{ $products->count() }} {{ $isRtl ? 'تصميم' : 'création(s)' }}</div>

        <div class="collection-grid-2col-mobile">
            @forelse($products as $product)
                @include('storefront._product-card', ['product' => $product])
            @empty
                <p style="grid-column:1/-1;padding:2rem 0;">{{ $isRtl ? 'لا توجد تصاميم مطابقة للفلاتر المختارة.' : 'Aucune création ne correspond à ces filtres.' }}</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
