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
    $resolveLookImg = static function (?string $path): string {
        if (! filled($path)) {
            return asset('images/adrin/bm-motion-cabin.webp');
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }
        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    };

    $showLifestyle = isset($lifestyleSection) ? (bool) $lifestyleSection->is_active : true;
    $lifestyleContent = is_array($lifestyleSection?->content ?? null) ? $lifestyleSection->content : [];
    $lifestyleEyebrow = trim((string) ($lifestyleContent['eyebrow'] ?? 'LOOKBOOK / 01')) ?: 'LOOKBOOK / 01';
    $lifestyleHeading = trim((string) ($lifestyleContent['heading'] ?? 'WORN IN MOTION.')) ?: 'WORN IN MOTION.';

    $productsById = $products->keyBy('id');
    $orderedProducts = $products->values();
    $lifestyleCards = [];

    foreach (($lifestyleContent['items'] ?? []) as $item) {
        if (! is_array($item) || empty($item['image']) || ! ($item['is_active'] ?? true)) {
            continue;
        }
        $linkedProduct = ! empty($item['product_id']) ? $productsById->get((int) $item['product_id']) : null;
        $lifestyleCards[] = [
            'image' => $resolveLookImg((string) $item['image']),
            'caption' => trim((string) ($item['caption'] ?? '')),
            'product_name' => $linkedProduct ? $linkedProduct->localized('name', 'fr') : 'VOIR LA COLLECTION',
            'product_price' => $linkedProduct ? number_format((float) $linkedProduct->price, 0, ',', ' ') . ' MAD' : null,
            'url' => $linkedProduct ? route('product.show', $linkedProduct->slug) : route('collection.index'),
            'is_custom' => true,
        ];
    }

    // Smart editorial defaults shown seamlessly until custom Lifestyle photos are uploaded in Admin
    if ($lifestyleCards === []) {
        $defaultLooks = [
            ['image' => 'images/adrin/bm-motion-seat.webp', 'caption' => 'TRANSIT · ROUTE'],
            ['image' => 'images/adrin/gt-02-grand-tourer.jpg', 'caption' => 'EXECUTIVE · CITY'],
            ['image' => 'images/adrin/bm-motion-cabin.webp', 'caption' => 'WEEKEND · MOTION'],
            ['image' => 'images/adrin/gt-04-vector.jpg', 'caption' => 'STUDIO · ACTIVE'],
        ];

        foreach ($defaultLooks as $i => $def) {
            $linkedProduct = $orderedProducts->get($i);
            $lifestyleCards[] = [
                'image' => asset($def['image']),
                'caption' => $def['caption'],
                'product_name' => $linkedProduct ? $linkedProduct->localized('name', 'fr') : 'COLLECTION 01',
                'product_price' => $linkedProduct ? number_format((float) $linkedProduct->price, 0, ',', ' ') . ' MAD' : null,
                'url' => $linkedProduct ? route('product.show', $linkedProduct->slug) : route('collection.index'),
                'is_custom' => false,
            ];
        }
    }

    $lifestyleCount = count($lifestyleCards);
    $dnaMaterials = [
        [
            'code' => '01 / MATTE',
            'label' => 'MATTE',
            'note' => 'Grain technique mat · tenue structurée',
            'image' => asset('images/adrin/bm-macro-matte.webp'),
            'alt' => 'ADRIN 01 / MATTE — Surface technique grainée et surpiqûres',
        ],
        [
            'code' => '02 / GLOSS',
            'label' => 'GLOSS',
            'note' => 'Contraste satiné · finitions métalliques',
            'image' => asset('images/adrin/bm-macro-gloss.webp'),
            'alt' => 'ADRIN 02 / GLOSS — Poignées souples et détails métalliques',
        ],
        [
            'code' => '03 / VOLUME',
            'label' => 'VOLUME',
            'note' => 'Reliefs sculptés · souplesse maîtrisée',
            'image' => asset('images/adrin/bm-macro-volume.webp'),
            'alt' => 'ADRIN 03 / VOLUME — Volumes sculpturaux matelassés',
        ],
    ];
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

            <div class="bm-drop-grid bm-drop-grid--cutout" data-cutout-ready="true">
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
         SECTION 03 — WORN IN MOTION (Smart Shop-the-Look Lifestyle Lookbook)
         Admin-manageable photos · Mobile horizontal peek swipe · Direct PDP links
         ================================================================== --}}
    @if($showLifestyle && $lifestyleCount > 0)
    <section class="bm-lifestyle" id="lifestyle" aria-labelledby="bmLifestyleTitle">
        <div class="bm-wrap">
            <header class="bm-life-head bm-reveal">
                <div>
                    <span class="bm-mono">{{ $lifestyleEyebrow }}</span>
                    <h2 class="bm-display" id="bmLifestyleTitle">{{ $lifestyleHeading }}</h2>
                </div>
                <div class="bm-life-head-meta">
                    <span class="bm-mono bm-life-counter" data-life-counter>01 / {{ str_pad((string) $lifestyleCount, 2, '0', STR_PAD_LEFT) }}</span>
                    <a href="{{ route('collection.index') }}" class="bm-head-link bm-life-all">
                        COLLECTION 01 →
                    </a>
                </div>
            </header>

            <div class="bm-life-track bm-life-track--cols-{{ min(4, max(2, $lifestyleCount)) }}" data-life-track>
                @foreach($lifestyleCards as $lookIdx => $look)
                    <article class="bm-life-card bm-reveal">
                        <a href="{{ $look['url'] }}" class="bm-life-media" aria-label="{{ $look['product_name'] }}">
                            <img
                                src="{{ $look['image'] }}"
                                alt="{{ $look['caption'] ? $look['caption'] . ' — ' . $look['product_name'] : $look['product_name'] }}"
                                class="{{ $look['is_custom'] ? '' : 'bm-img-mono' }}"
                                loading="lazy"
                                decoding="async"
                            />
                        </a>

                        <a href="{{ $look['url'] }}" class="bm-life-bar">
                            <div class="bm-life-bar-info">
                                @if($look['caption'] !== '')
                                    <span class="bm-mono bm-life-tag">{{ $look['caption'] }}</span>
                                @endif
                                <span class="bm-life-product">
                                    <strong>{{ $look['product_name'] }}</strong>
                                    @if($look['product_price'])
                                        <span class="bm-life-price">{{ $look['product_price'] }}</span>
                                    @endif
                                </span>
                            </div>
                            <span class="bm-life-go" aria-hidden="true">↗</span>
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ==================================================================
         SECTION 04 — BRAND DNA & INTERACTIVE MATERIALS (NOT JUST BLACK.)
         Compact Brand Story + Interactive 3-Tab Material Switcher + Closing Bar
         ================================================================== --}}
    <section class="bm-dna" id="materials" aria-labelledby="bmDnaTitle" data-dna-switcher>
        <span id="atelier" class="bm-anchor-pin" aria-hidden="true"></span>
        <div class="bm-wrap">
            <div class="bm-dna-grid">
                <div class="bm-dna-copy bm-reveal">
                    <span class="bm-mono bm-dna-kicker">MADE IN MOROCCO · BRAND DNA</span>
                    <h2 class="bm-display bm-dna-title" id="bmDnaTitle">NOT JUST<br />BLACK.</h2>
                    <p class="bm-dna-lead">
                        Pensé et fabriqué au Maroc — entre allure contemporaine, mouvement et matières sculpturales.
                    </p>

                    <div class="bm-dna-tabs" role="tablist" aria-label="Matières ADRIN">
                        @foreach($dnaMaterials as $mIdx => $mat)
                            <button
                                type="button"
                                class="bm-dna-tab {{ $mIdx === 0 ? 'is-active' : '' }}"
                                role="tab"
                                id="bmDnaTab{{ $mIdx }}"
                                aria-selected="{{ $mIdx === 0 ? 'true' : 'false' }}"
                                aria-controls="bmDnaSlide{{ $mIdx }}"
                                data-dna-tab="{{ $mIdx }}"
                                data-dna-code="{{ $mat['code'] }}"
                            >
                                <span class="bm-dna-tab-top">
                                    <span class="bm-mono">{{ $mat['code'] }}</span>
                                    <span class="bm-dna-tab-arrow" aria-hidden="true">→</span>
                                </span>
                                <span class="bm-dna-tab-note">{{ $mat['note'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="bm-dna-visual bm-reveal">
                    <div class="bm-dna-stage">
                        @foreach($dnaMaterials as $mIdx => $mat)
                            <div
                                class="bm-dna-slide {{ $mIdx === 0 ? 'is-active' : '' }}"
                                id="bmDnaSlide{{ $mIdx }}"
                                role="tabpanel"
                                aria-labelledby="bmDnaTab{{ $mIdx }}"
                                data-dna-slide="{{ $mIdx }}"
                            >
                                <img
                                    src="{{ $mat['image'] }}"
                                    alt="{{ $mat['alt'] }}"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </div>
                        @endforeach
                    </div>
                    <div class="bm-dna-stage-foot bm-mono">
                        <span data-dna-caption>{{ $dnaMaterials[0]['code'] }}</span>
                        <span>ADRIN ATELIER · MAROC</span>
                    </div>
                </div>
            </div>

            <div class="bm-dna-signoff bm-reveal">
                <div class="bm-dna-signoff-left">
                    <span class="bm-display bm-dna-motto">MOVE YOUR OWN WAY.</span>
                    <span class="bm-mono bm-dna-pillars">FASHION · FUNCTION · FREEDOM</span>
                </div>
                <a href="{{ route('collection.index') }}" class="bm-cta bm-cta-light">
                    <span>VOIR LA COLLECTION</span>
                    <span class="bm-arrow" aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </section>

</div>
@endsection
