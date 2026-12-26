@extends('layouts.storefront')

@push('styles')
    <!-- Homepage-Only Editorial Typography (Space Grotesk + IBM Plex Mono) -->
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap" />
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
    <noscript><link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" /></noscript>
    <link rel="stylesheet" href="{{ asset('css/adrin-home.css') }}?v={{ @filemtime(public_path('css/adrin-home.css')) ?: 1 }}" />
@endpush

@push('scripts')
    <script defer src="{{ asset('js/adrin-home.js') }}?v={{ @filemtime(public_path('js/adrin-home.js')) ?: 1 }}"></script>
@endpush

@section('content')
@php
    $hasHeroVideo = file_exists(public_path('videos/adrin-hero.mp4'));
    $womenEditorialPath = file_exists(public_path('images/adrin/editorial/women-campaign.webp'))
        ? asset('images/adrin/editorial/women-campaign.webp')
        : asset('images/adrin/bm-motion-seat.webp');
    $menEditorialPath = file_exists(public_path('images/adrin/editorial/men-campaign.webp'))
        ? asset('images/adrin/editorial/men-campaign.webp')
        : asset('images/adrin/gt-04-vector.jpg');
    $hasWorkshopPhoto = file_exists(public_path('images/adrin/editorial/atelier-workshop.webp'));
    $hasLifestyleUrban = file_exists(public_path('images/adrin/editorial/lifestyle-urban.webp'));
    $hasLifestyleStudio = file_exists(public_path('images/adrin/editorial/lifestyle-studio.webp'));

    $womenCollectionUrl = $collections->firstWhere('slug', 'signature')
        ? route('collection.index', ['line' => 'signature'])
        : route('collection.index');
    $menCollectionUrl = $collections->firstWhere('slug', 'motion')
        ? route('collection.index', ['line' => 'motion'])
        : route('collection.index');
@endphp

<div class="adrin-home" id="adrinHome">

    {{-- ==================================================================
         SECTION 01 — CINEMATIC HERO (BLACK IN MOTION.)
         ================================================================== --}}
    <section class="bm-hero" id="hero" aria-label="ADRIN — Black In Motion">
        <div class="bm-hero-grid">
            <div class="bm-hero-copy">
                <div class="bm-hero-topmeta bm-reveal">
                    <span class="bm-mono">THE FOUNDING COLLECTION / 01</span>
                    <span class="bm-mono">BLACK ACTIVE LUXURY</span>
                </div>

                <div class="bm-hero-main">
                    <h1 class="bm-display bm-hero-title">
                        <span class="bm-line">BLACK</span>
                        <span class="bm-line bm-line-indent">IN</span>
                        <span class="bm-line">MOTION.</span>
                    </h1>

                    <p class="bm-hero-tagline bm-reveal">FASHION. FUNCTION. FREEDOM.</p>

                    <div class="bm-hero-cta-wrap bm-reveal">
                        <a href="#the-black-drop" class="bm-cta bm-cta-light">
                            <span>DÉCOUVRIR LA COLLECTION</span>
                            <span class="bm-arrow" aria-hidden="true">→</span>
                        </a>
                    </div>
                </div>

                <div class="bm-hero-footmeta bm-reveal">
                    <span class="bm-mono">DESIGNED &amp; CRAFTED IN MOROCCO</span>
                    <span class="bm-mono">01 // 08</span>
                </div>
            </div>

            <div class="bm-hero-stage" aria-label="ADRIN Product in Motion">
                @if($hasHeroVideo)
                    <video
                        autoplay
                        muted
                        loop
                        playsinline
                        preload="metadata"
                        poster="{{ asset('images/adrin/bm-hero-still.webp') }}"
                    >
                        <source src="{{ asset('videos/adrin-hero.mp4') }}" type="video/mp4" />
                    </video>
                @else
                    <img
                        src="{{ asset('images/adrin/bm-hero-still.webp') }}"
                        alt="ADRIN — Black In Motion · Founding Collection 01"
                        fetchpriority="high"
                        decoding="async"
                    />
                    <img
                        data-bm-motion="{{ asset('images/adrin/hero-gt-motion.webp') }}"
                        alt=""
                        aria-hidden="true"
                        class="bm-hero-motion"
                    />
                @endif

                <div class="bm-hero-stage-caption">
                    <span class="bm-mono">MATTE × GLOSS × SOFT VOLUME</span>
                    <span class="bm-mono">MAROC · 001</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================================================================
         SECTION 02 — THE BLACK DROP (Asymmetric Editorial Fashion Showroom)
         ================================================================== --}}
    <section class="bm-drop" id="the-black-drop" aria-labelledby="bmDropTitle">
        <div class="bm-wrap">
            <header class="bm-section-head bm-reveal">
                <div>
                    <span class="bm-mono">FOUNDING COLLECTION / 01</span>
                    <h2 class="bm-display" id="bmDropTitle">THE BLACK DROP.</h2>
                </div>
                <a href="{{ route('collection.index') }}" class="bm-head-link">
                    VOIR TOUTE LA COLLECTION →
                </a>
            </header>

            <div class="bm-drop-grid">
                @foreach($products as $idx => $product)
                    @php
                        $itemModifier = $idx === 0
                            ? 'bm-drop-item--hero'
                            : ($idx <= 2 ? 'bm-drop-item--side' : 'bm-drop-item--row');
                        $primaryImg = $product->imageUrl($product->primary_image);
                        $rawHover = $product->secondary_image;
                        $hoverImg = filled($rawHover)
                            && $rawHover !== $product->primary_image
                            && ! str_contains((string) $rawHover, 'gt-collection-001')
                            ? $product->imageUrl($rawHover)
                            : null;
                        $firstSku = $product->variants->first()?->sku
                            ?? ('ADR-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT));
                        $collectionLabel = $product->collection?->name_fr ?? 'COLLECTION 01';
                    @endphp
                    <a
                        href="{{ route('product.show', $product->slug) }}"
                        class="bm-drop-item {{ $itemModifier }} bm-reveal"
                        aria-label="{{ $product->localized('name', 'fr') }} — {{ number_format((float) $product->price, 0, ',', ' ') }} MAD"
                    >
                        <div class="bm-drop-media">
                            <img
                                src="{{ $primaryImg }}"
                                alt="{{ $product->localized('name', 'fr') }}"
                                class="bm-img-main"
                                loading="lazy"
                                decoding="async"
                            />
                            @if($hoverImg)
                                <img
                                    src="{{ $hoverImg }}"
                                    alt=""
                                    aria-hidden="true"
                                    class="bm-img-alt"
                                    loading="lazy"
                                    decoding="async"
                                />
                            @endif
                        </div>

                        <div class="bm-drop-info">
                            <div class="bm-drop-meta bm-mono">
                                <span>{{ $firstSku }}</span>
                                <span>{{ $collectionLabel }}</span>
                            </div>
                            <div class="bm-drop-title-row">
                                <h3 class="bm-drop-name">{{ $product->localized('name', 'fr') }}</h3>
                                <span class="bm-drop-price">{{ number_format((float) $product->price, 0, ',', ' ') }} MAD</span>
                            </div>
                            @if(filled($product->subtitle_fr))
                                <p class="bm-drop-desc">{{ $product->subtitle_fr }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ==================================================================
         SECTION 03 — TWO WORLDS. ONE DNA.
         ================================================================== --}}
    <section class="bm-worlds" id="two-worlds" aria-label="Two Worlds. One DNA.">
        <div class="bm-worlds-bar">
            <div class="bm-wrap bm-worlds-bar-inner">
                <span class="bm-mono">03 // TWO WORLDS. ONE DNA.</span>
                <span class="bm-mono">LIFESTYLE × PERFORMANCE</span>
            </div>
        </div>

        <div class="bm-worlds-split">
            {{-- Women's Campaign Panel: Bright Architectural Background --}}
            <a href="{{ $womenCollectionUrl }}" class="bm-world-panel bm-world-panel--women bm-reveal" id="world-women">
                <div class="bm-world-top bm-mono">
                    <span>01 / FEMME · LIFESTYLE</span>
                    <span>COLLECTION 01</span>
                </div>

                <div class="bm-world-visual" data-editorial-slot="women-campaign">
                    <img
                        src="{{ $womenEditorialPath }}"
                        alt="ADRIN Femme — Life In Motion"
                        class="bm-img-mono"
                        loading="lazy"
                        decoding="async"
                        data-bm-parallax
                    />
                </div>

                <div class="bm-world-bottom">
                    <div>
                        <h2 class="bm-display bm-world-title">LIFE IN<br />MOTION.</h2>
                        <p class="bm-world-sub">Fashion. Daily life. Sport.</p>
                    </div>
                    <span class="bm-world-arrow" aria-hidden="true">→</span>
                </div>
            </a>

            {{-- Men's Campaign Panel: Dark Industrial Background --}}
            <a href="{{ $menCollectionUrl }}" class="bm-world-panel bm-world-panel--men bm-reveal" id="world-men">
                <div class="bm-world-top bm-mono">
                    <span>02 / HOMME · ATHLETIC</span>
                    <span>COLLECTION 01</span>
                </div>

                <div class="bm-world-visual" data-editorial-slot="men-campaign">
                    <img
                        src="{{ $menEditorialPath }}"
                        alt="ADRIN Homme — Built For Sport"
                        class="bm-img-mono"
                        loading="lazy"
                        decoding="async"
                        data-bm-parallax
                    />
                </div>

                <div class="bm-world-bottom">
                    <div>
                        <h2 class="bm-display bm-world-title">BUILT FOR<br />SPORT.</h2>
                        <p class="bm-world-sub">Athletic energy. Contemporary style.</p>
                    </div>
                    <span class="bm-world-arrow" aria-hidden="true">→</span>
                </div>
            </a>
        </div>
    </section>

    {{-- ==================================================================
         SECTION 04 — THE MATERIAL LANGUAGE (NOT JUST BLACK.)
         ================================================================== --}}
    <section class="bm-materials" id="materials" aria-labelledby="bmMaterialsTitle">
        <div class="bm-wrap">
            <div class="bm-materials-head bm-reveal">
                <div>
                    <span class="bm-mono">04 // THE MATERIAL LANGUAGE</span>
                    <h2 class="bm-display" id="bmMaterialsTitle">NOT JUST<br />BLACK.</h2>
                </div>
                <p class="bm-materials-lead">
                    Le noir chez ADRIN n’est jamais plat. Il se lit par le dialogue entre surfaces mates,
                    éclats maîtrisés et volumes souples façonnés pour capter la lumière en mouvement.
                </p>
            </div>

            <div class="bm-materials-gallery">
                <article class="bm-mat-card bm-reveal">
                    <div class="bm-mat-frame">
                        <img
                            src="{{ asset('images/adrin/bm-macro-matte.webp') }}"
                            alt="ADRIN 01 / MATTE — Surface technique grainée et surpiqûres"
                            loading="lazy"
                            decoding="async"
                        />
                    </div>
                    <div class="bm-mat-caption">
                        <span class="bm-mono bm-mat-code">01 / MATTE</span>
                        <p>Matière technique grain fin, absorption lumineuse franche et piqûres précises.</p>
                    </div>
                </article>

                <article class="bm-mat-card bm-mat-card--offset bm-reveal">
                    <div class="bm-mat-frame">
                        <img
                            src="{{ asset('images/adrin/bm-macro-gloss.webp') }}"
                            alt="ADRIN 02 / GLOSS — Poignées souples et détails métalliques"
                            loading="lazy"
                            decoding="async"
                        />
                    </div>
                    <div class="bm-mat-caption">
                        <span class="bm-mono bm-mat-code">02 / GLOSS</span>
                        <p>Contraste satiné des poignées roulées, glissières métalliques et arêtes soulignées.</p>
                    </div>
                </article>

                <article class="bm-mat-card bm-reveal">
                    <div class="bm-mat-frame">
                        <img
                            src="{{ asset('images/adrin/bm-macro-volume.webp') }}"
                            alt="ADRIN 03 / SOFT VOLUME — Volumes sculpturaux matelassés"
                            loading="lazy"
                            decoding="async"
                        />
                    </div>
                    <div class="bm-mat-caption">
                        <span class="bm-mono bm-mat-code">03 / SOFT VOLUME</span>
                        <p>Reliefs rembourrés, courbes organiques et tenue architecturale sans rigidité.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ==================================================================
         SECTION 05 — GRAPHIC EXPRESSION (TYPE AS ART.)
         ================================================================== --}}
    <section class="bm-graphic" id="graphic-expression" aria-labelledby="bmGraphicTitle">
        <div class="bm-graphic-bgletters" aria-hidden="true">
            <span>A</span><span>D</span><span>R</span><span>I</span><span>N</span>
        </div>

        <div class="bm-wrap bm-graphic-grid">
            <div class="bm-reveal">
                <span class="bm-mono">05 // GRAPHIC EXPRESSION</span>
                <h2 class="bm-display bm-graphic-title" id="bmGraphicTitle">TYPE<br />AS ART.</h2>
                <p class="bm-graphic-text">
                    Chez ADRIN, la typographie ne décore pas l’objet : elle dialogue avec la surface noire,
                    structure l’espace et inscrit chaque création dans un langage graphique contemporain.
                </p>
                <span class="bm-mono bm-concept-tag">CONCEPT ÉDITORIAL · ÉDITION GRAPHIQUE — ARCHIVE</span>
            </div>

            <div class="bm-graphic-plate-wrap bm-reveal">
                <img
                    src="{{ asset('images/adrin/bm-graphic-plate.webp') }}"
                    alt="ADRIN — Type As Art · Étude graphique monochrome"
                    loading="lazy"
                    decoding="async"
                />
                <div class="bm-graphic-plate-foot bm-mono">
                    <span>STUDY 05 / MONOCHROME SURFACE</span>
                    <span>ADRIN STUDIO · MAROC</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================================================================
         SECTION 06 — THE ADRIN ATELIER (MADE HERE. MADE DIFFERENT.)
         ================================================================== --}}
    <section class="bm-atelier" id="atelier" aria-labelledby="bmAtelierTitle">
        <div class="bm-wrap bm-atelier-triptych">
            {{-- Part 1: Authentic Workshop Imagery (Auto-loads real photo if placed; explicit placeholder otherwise) --}}
            <div class="bm-reveal" data-editorial-slot="atelier-workshop">
                @if($hasWorkshopPhoto)
                    <div class="bm-atelier-detail" style="height:100%;">
                        <img
                            src="{{ asset('images/adrin/editorial/atelier-workshop.webp') }}"
                            alt="Atelier ADRIN Maroc — Confection et assemblage"
                            class="bm-img-mono"
                            loading="lazy"
                            decoding="async"
                        />
                        <span class="bm-mono">ATELIER ADRIN · MAROC</span>
                    </div>
                @else
                    <div class="bm-editorial-placeholder" role="img" aria-label="Emplacement photo atelier ADRIN Maroc">
                        <span class="bm-mono">SLOT ÉDITORIAL / ATELIER</span>
                        <div class="bm-placeholder-center">
                            <strong>ATELIER ADRIN · MAROC</strong>
                            <span>PHOTOGRAPHIE AUTHENTIQUE D’ATELIER À INTÉGRER</span>
                            <span>/public/images/adrin/editorial/atelier-workshop.webp</span>
                        </div>
                        <span class="bm-mono">COUPE · PIQUAGE · ASSEMBLAGE</span>
                    </div>
                @endif
            </div>

            {{-- Part 2: Typographic Narrative --}}
            <div class="bm-atelier-narrative bm-reveal">
                <div>
                    <span class="bm-mono">06 // THE ADRIN ATELIER</span>
                    <h2 class="bm-display bm-atelier-title" id="bmAtelierTitle">MADE HERE.<br />MADE DIFFERENT.</h2>
                    <p class="bm-atelier-quote">
                        « Pensé et fabriqué au Maroc. Chaque création ADRIN traduit notre recherche
                        d'équilibre entre design, mouvement et fonctionnalité. »
                    </p>
                </div>

                <div>
                    <div class="bm-atelier-steps">
                        <div>
                            <span>01</span>
                            <strong>Coupe</strong>
                        </div>
                        <div>
                            <span>02</span>
                            <strong>Assemblage</strong>
                        </div>
                        <div>
                            <span>03</span>
                            <strong>Finition</strong>
                        </div>
                    </div>

                    <a href="{{ route('legal.imprint') }}" class="bm-cta bm-cta-dark">
                        <span>DÉCOUVRIR NOTRE ATELIER</span>
                        <span class="bm-arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            </div>

            {{-- Part 3: Close-up Craftsmanship Detail --}}
            <div class="bm-atelier-detail bm-reveal">
                <img
                    src="{{ asset('images/adrin/bm-macro-gloss.webp') }}"
                    alt="Détail de confection et surpiqûre ADRIN"
                    loading="lazy"
                    decoding="async"
                />
                <span class="bm-mono">DETAIL // FINITION &amp; SURPIQÛRE</span>
            </div>
        </div>
    </section>

    {{-- ==================================================================
         SECTION 07 — ADRIN IN MOTION (YOUR LIFE. YOUR RHYTHM.)
         ================================================================== --}}
    <section class="bm-motion" id="in-motion" aria-labelledby="bmMotionTitle">
        <div class="bm-wrap">
            <header class="bm-motion-head bm-reveal">
                <div>
                    <span class="bm-mono">07 // ADRIN IN MOTION</span>
                    <h2 class="bm-display" id="bmMotionTitle">YOUR LIFE.<br />YOUR RHYTHM.</h2>
                </div>
                <p>
                    Architecture urbaine, studios contemporains, rythme quotidien et échappées courtes :
                    une allure noire pensée pour accompagner chaque cadence au Maroc.
                </p>
            </header>

            <div class="bm-magazine">
                <figure class="bm-mag-fig bm-mag-fig--a bm-reveal">
                    <div class="bm-mag-frame">
                        <img
                            src="{{ asset('images/adrin/bm-motion-cabin.webp') }}"
                            alt="ADRIN en déplacement — Silhouettes en mouvement"
                            loading="lazy"
                            decoding="async"
                            data-bm-parallax
                        />
                    </div>
                    <figcaption class="bm-mono">
                        <span>01 / ROUTE &amp; TRANSIT</span>
                        <span>COLLECTION 01</span>
                    </figcaption>
                </figure>

                <figure class="bm-mag-fig bm-mag-fig--b bm-reveal" data-editorial-slot="lifestyle-urban">
                    @if($hasLifestyleUrban)
                        <div class="bm-mag-frame">
                            <img
                                src="{{ asset('images/adrin/editorial/lifestyle-urban.webp') }}"
                                alt="ADRIN — Campagne urbaine Maroc"
                                class="bm-img-mono"
                                loading="lazy"
                                decoding="async"
                            />
                        </div>
                    @else
                        <div class="bm-editorial-placeholder bm-editorial-placeholder--light" style="min-height:100%;">
                            <span class="bm-mono">EDITORIAL SLOT 01</span>
                            <div class="bm-placeholder-center">
                                <strong>URBAN ARCHITECTURE · MAROC</strong>
                                <span>CAMPAGNE LIFESTYLE À INTÉGRER</span>
                                <span>/public/images/adrin/editorial/lifestyle-urban.webp</span>
                            </div>
                            <span class="bm-mono">CASABLANCA / RABAT</span>
                        </div>
                    @endif
                    <figcaption class="bm-mono">
                        <span>02 / ARCHITECTURE URBAINE</span>
                        <span>MAROC</span>
                    </figcaption>
                </figure>

                <figure class="bm-mag-fig bm-mag-fig--c bm-reveal" data-editorial-slot="lifestyle-studio">
                    @if($hasLifestyleStudio)
                        <div class="bm-mag-frame">
                            <img
                                src="{{ asset('images/adrin/editorial/lifestyle-studio.webp') }}"
                                alt="ADRIN — Studio et mouvement contemporain"
                                class="bm-img-mono"
                                loading="lazy"
                                decoding="async"
                            />
                        </div>
                    @else
                        <div class="bm-editorial-placeholder" style="min-height:100%;">
                            <span class="bm-mono">EDITORIAL SLOT 02</span>
                            <div class="bm-placeholder-center">
                                <strong>STUDIO &amp; MOVEMENT</strong>
                                <span>CAMPAGNE PORTÉE À INTÉGRER</span>
                                <span>/public/images/adrin/editorial/lifestyle-studio.webp</span>
                            </div>
                            <span class="bm-mono">BLACK ACTIVE LUXURY</span>
                        </div>
                    @endif
                    <figcaption class="bm-mono">
                        <span>03 / STUDIO &amp; SPORT</span>
                        <span>BLACK ACTIVE</span>
                    </figcaption>
                </figure>

                <figure class="bm-mag-fig bm-mag-fig--d bm-reveal">
                    <div class="bm-mag-frame">
                        <img
                            src="{{ asset('images/adrin/gt-collection-001.jpg') }}"
                            alt="ADRIN — Vue d’ensemble Collection 01"
                            class="bm-img-mono"
                            loading="lazy"
                            decoding="async"
                        />
                    </div>
                    <figcaption class="bm-mono">
                        <span>04 / ARCHIVE STUDIO · 06 SILHOUETTES</span>
                        <span>DESIGNED IN MOROCCO</span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- ==================================================================
         SECTION 08 — BRAND MANIFESTO (Flows Directly Into Existing Footer)
         ================================================================== --}}
    <section class="bm-manifesto" id="manifesto" aria-label="ADRIN Manifesto">
        <div class="bm-wrap">
            <h2 class="bm-display bm-manifesto-title bm-reveal">
                MOVE YOUR<br />OWN WAY.
            </h2>

            <div class="bm-manifesto-bar bm-reveal">
                <span class="bm-manifesto-brand">ADRIN</span>
                <span class="bm-mono">FASHION. FUNCTION. FREEDOM.</span>
                <span class="bm-mono">BLACK ACTIVE LUXURY · MAROC</span>
            </div>
        </div>
    </section>

</div>
@endsection
