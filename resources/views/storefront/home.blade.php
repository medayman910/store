@extends('layouts.storefront')

@push('styles')
    <!-- Homepage-Only Editorial Typography (Space Grotesk + Bodoni Moda + IBM Plex Mono) -->
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,500;6..96,600&family=IBM+Plex+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap" />
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,500;6..96,600&family=IBM+Plex+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
    <noscript><link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,500;6..96,600&family=IBM+Plex+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" /></noscript>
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
         SECTION 01 — KINETIC MONUMENTAL HERO (A · D · R · I · N IN MOTION)
         4-Layer 3D Depth Stack: Concrete Backdrop -> Back Letters (A, D, R)
         -> Floating Matte x Gloss Bag -> Front Letters (I, N) + Editorial HUD
         ================================================================== --}}
    <section class="bm-khero" id="hero" aria-label="ADRIN — Black In Motion">
        <h1 class="bm-sr-only">ADRIN — Black In Motion. The Founding Collection 01. Designed &amp; Crafted in Morocco.</h1>

        {{-- Layer 1: Brutalist Monochrome Concrete Light-Slash Backdrop --}}
        <div class="bm-khero-bg" aria-hidden="true">
            <img
                src="{{ asset('images/adrin/bm-hero-concrete.webp') }}"
                alt=""
                fetchpriority="high"
                decoding="async"
                data-kdepth="0.14"
            />
        </div>

        {{-- Layer 2: Back Kinetic Letters (Glide BEHIND the floating ADRIN bag) --}}
        <div class="bm-khero-letters bm-khero-letters--back" aria-hidden="true">
            <span class="bm-kletter bm-kletter--a" data-kdepth="0.42" data-kpointer="18">
                <span class="bm-kletter-glyph">A</span>
            </span>
            <span class="bm-kletter bm-kletter--d" data-kdepth="-0.34" data-kpointer="-22">
                <span class="bm-kletter-glyph">D</span>
            </span>
            <span class="bm-kletter bm-kletter--r" data-kdepth="0.48" data-kpointer="15">
                <span class="bm-kletter-glyph">R</span>
            </span>
        </div>

        {{-- Layer 3: Floating Matte x Gloss ADRIN Bag (Focal Hero Plane) --}}
        <div class="bm-khero-bag-wrap" data-kdepth="0.10" data-kpointer="-10">
            <img
                src="{{ asset('images/adrin/bm-hero-bag-cutout.webp') }}"
                alt="ADRIN — Sac Black Active Luxury Matte × Gloss"
                class="bm-khero-bag-img"
                fetchpriority="high"
                decoding="async"
            />
        </div>

        {{-- Layer 4: Front Kinetic Letters (Glide IN FRONT OF strap & concrete ledge) --}}
        <div class="bm-khero-letters bm-khero-letters--front" aria-hidden="true">
            <span class="bm-kletter bm-kletter--i" data-kdepth="-0.62" data-kpointer="24">
                <span class="bm-kletter-glyph">I</span>
            </span>
            <span class="bm-kletter bm-kletter--n" data-kdepth="-0.78" data-kpointer="-26">
                <span class="bm-kletter-glyph">N</span>
            </span>
        </div>

        {{-- Layer 5: Swiss Monospace Editorial Captions, Bottom Macro Insets & Minimal CTA --}}
        <div class="bm-khero-hud">
            <div class="bm-kcap bm-kcap--tl bm-mono">
                <span>THE</span>
                <span>FOUNDING</span>
                <span>COLLECTION</span>
                <span>/ 01</span>
                <i class="bm-krule" aria-hidden="true"></i>
            </div>

            <div class="bm-kcap bm-kcap--tr bm-mono">
                <span>DESIGNED &amp;</span>
                <span>CRAFTED IN</span>
                <span>MOROCCO</span>
                <i class="bm-krule" aria-hidden="true"></i>
            </div>

            <div class="bm-kcap bm-kcap--bl bm-mono">
                <span>MATTE</span>
                <span>GLOSS</span>
                <span>VOLUME</span>
                <i class="bm-krule" aria-hidden="true"></i>
            </div>

            <div class="bm-khero-cta">
                <a href="#the-black-drop" class="bm-cta bm-cta-light">
                    <span>DÉCOUVRIR LA COLLECTION</span>
                    <span class="bm-arrow" aria-hidden="true">→</span>
                </a>
            </div>
        </div>

        {{-- Bottom-Left Flush Twin Macro Texture Insets (Matte + Gloss) --}}
        <div class="bm-khero-insets" aria-label="Détails matières Matte et Gloss">
            <a href="#materials" class="bm-kinset" title="01 / MATTE">
                <img src="{{ asset('images/adrin/bm-hero-inset-matte.webp') }}" alt="Texture Matte ADRIN" decoding="async" />
            </a>
            <a href="#materials" class="bm-kinset" title="02 / GLOSS">
                <img src="{{ asset('images/adrin/bm-hero-inset-gloss.webp') }}" alt="Texture Gloss ADRIN" decoding="async" />
            </a>
        </div>
    </section>

    {{-- ==================================================================
         SECTION 02 — THE BLACK DROP (Pure-White Borderless Cut-Out Ready Gallery)
         Zero borders · Zero floating badges · Uniform baseline · Hover + Mobile Swipe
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

            @php
                // Fallback macro close-ups used only until a dedicated per-product secondary_image is uploaded in Admin
                $detailFallbacks = [
                    asset('images/adrin/bm-macro-volume.webp'),
                    asset('images/adrin/bm-macro-gloss.webp'),
                    asset('images/adrin/bm-macro-matte.webp'),
                ];
            @endphp

            <div class="bm-drop-grid" data-cutout-ready="true">
                @foreach($products as $idx => $product)
                    @php
                        $primaryImg = $product->imageUrl($product->primary_image);
                        $rawSecondary = $product->secondary_image;
                        $hasCustomSecondary = filled($rawSecondary)
                            && $rawSecondary !== $product->primary_image
                            && ! str_contains((string) $rawSecondary, 'gt-collection-001');
                        $secondaryImg = $hasCustomSecondary
                            ? $product->imageUrl($rawSecondary)
                            : $detailFallbacks[$idx % count($detailFallbacks)];
                        $pdpUrl = route('product.show', $product->slug);
                        $productName = $product->localized('name', 'fr');
                        $formattedPrice = number_format((float) $product->price, 0, ',', ' ') . ' MAD';
                    @endphp
                    <article class="bm-drop-card bm-reveal" data-drop-card>
                        {{-- Clean Borderless Visual Stage: Zero Badges, Desktop Hover + Mobile Touch Swipe --}}
                        <div class="bm-drop-stage">
                            <div class="bm-drop-track" data-drop-track aria-label="{{ $productName }} — Aperçu">
                                <a href="{{ $pdpUrl }}" class="bm-drop-slide bm-drop-slide--primary" aria-label="{{ $productName }} — {{ $formattedPrice }}">
                                    <img
                                        src="{{ $primaryImg }}"
                                        alt="{{ $productName }}"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                </a>
                                <a href="{{ $pdpUrl }}" class="bm-drop-slide bm-drop-slide--secondary" aria-label="{{ $productName }} — Détail matière" tabindex="-1">
                                    <img
                                        src="{{ $secondaryImg }}"
                                        alt="{{ $productName }} — Détail matière"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                </a>
                            </div>
                        </div>

                        {{-- Discreet 2-Segment Indicator STRICTLY BELOW the image (never overlapping photo) --}}
                        <div class="bm-drop-dots" aria-hidden="true">
                            <span class="bm-drop-dot is-active" data-drop-dot="0"></span>
                            <span class="bm-drop-dot" data-drop-dot="1"></span>
                        </div>

                        {{-- Quiet Editorial Metadata Below Baseline --}}
                        <a href="{{ $pdpUrl }}" class="bm-drop-meta-link">
                            <div class="bm-drop-title-row">
                                <h3 class="bm-drop-name">{{ $productName }}</h3>
                                <span class="bm-drop-price">{{ $formattedPrice }}</span>
                            </div>
                            @if(filled($product->subtitle_fr))
                                <p class="bm-drop-desc">{{ $product->subtitle_fr }}</p>
                            @endif
                        </a>
                    </article>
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
