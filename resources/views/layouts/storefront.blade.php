@php
    use App\Models\HomepageSection;
    use App\Models\StoreSetting;
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $settings = StoreSetting::allAsMap();
    $annBlock = HomepageSection::getBlock('announcement');
    $annMessages = $isRtl
        ? ($annBlock['messages_ar'] ?? ['ADRIN · BLACK ACTIVE LUXURY', 'FASHION · FUNCTION · FREEDOM', 'صُممت وصُنعت في المغرب', 'التوصيل لجميع مدن المغرب · الدفع عند الاستلام'])
        : ($annBlock['messages_fr'] ?? ['ADRIN · BLACK ACTIVE LUXURY', 'FASHION · FUNCTION · FREEDOM', 'DESIGNED & CRAFTED IN MOROCCO', 'LIVRAISON MAROC · PAIEMENT À LA LIVRAISON']);
    $whatsapp = preg_replace('/[^0-9]/', '', $settings['whatsapp_number'] ?? '212600000000');
    $metaEnabled = ($settings['meta_pixel_enabled'] ?? '0') === '1' && filled($settings['meta_pixel_id'] ?? '');
    $tiktokEnabled = ($settings['tiktok_pixel_enabled'] ?? '0') === '1' && filled($settings['tiktok_pixel_id'] ?? '');
    $transparentHeader = request()->routeIs('home');
    $brandName = $settings['brand_name'] ?? 'ADRIN';
    $useImageLogo = ($settings['use_image_logo'] ?? '1') === '1';
    $resolveMedia = function (?string $path, ?string $fallback = null): ?string {
        if (!filled($path)) return $fallback;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) return $path;
        if (str_starts_with($path, 'images/')) {
            $ver = @filemtime(public_path($path)) ?: 1;
            return asset($path) . '?v=' . $ver;
        }
        return asset('storage/' . ltrim($path, '/'));
    };
    $logoDarkVer = @filemtime(public_path('images/adrin/adrin-logo-dark.png')) ?: 1;
    $logoLightVer = @filemtime(public_path('images/adrin/adrin-logo-light.png')) ?: 1;
    $brandLogoUrl = $resolveMedia($settings['brand_logo'] ?? null, asset('images/adrin/adrin-logo-dark.png') . '?v=' . $logoDarkVer);
    $brandLogoDarkUrl = $resolveMedia($settings['brand_logo_dark'] ?? null, asset('images/adrin/adrin-logo-light.png') . '?v=' . $logoLightVer);
    $brandMonogramUrl = $resolveMedia($settings['brand_monogram'] ?? null, asset('images/adrin/adrin-monogram.png'));
    $logoHeightDesktop = max(16, min(72, (int) ($settings['brand_logo_height_desktop'] ?? 23)));
    $logoHeightMobile = max(14, min(56, (int) ($settings['brand_logo_height_mobile'] ?? 17)));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    @php
        $favVer = @filemtime(public_path('favicon.ico')) ?: 1;
        $defaultSeoTitle = 'ADRIN — Black Active Luxury | Sacs & Bagagerie Maroc';
        $defaultSeoDesc = 'ADRIN — Maison marocaine de sacs contemporains. Black Active Luxury : Fashion, Function, Freedom. Livraison partout au Maroc, paiement à la livraison.';
    @endphp
    <title>@yield('title', $settings['seo_title'] ?? $defaultSeoTitle)</title>
    <meta name="description" content="@yield('meta_description', $settings['seo_description'] ?? $defaultSeoDesc)" />
    <link rel="canonical" href="{{ url()->current() }}" />
    <meta name="theme-color" content="#0A0A0A" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ $favVer }}" />
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}?v={{ $favVer }}" />
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v={{ $favVer }}" />
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ $favVer }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v={{ $favVer }}" />
    <meta property="og:site_name" content="ADRIN" />
    <meta property="og:title" content="@yield('title', $settings['seo_title'] ?? $defaultSeoTitle)" />
    <meta property="og:description" content="@yield('meta_description', $settings['seo_description'] ?? $defaultSeoDesc)" />
    <meta property="og:type" content="@yield('og_type', 'website')" />
    <meta property="og:image" content="@yield('og_image', asset('images/adrin/bm-hero-campaign.webp'))" />
    @stack('structured_data')

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" />
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
    <noscript><link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" /></noscript>
    @if(request()->routeIs('home'))
        <link rel="preload" as="image" href="{{ asset('images/adrin/bm-hero-campaign.webp') }}" imagesrcset="{{ asset('images/adrin/bm-hero-campaign-mobile.webp') }} 780w, {{ asset('images/adrin/bm-hero-campaign.webp') }} 844w" imagesizes="(max-width: 768px) 100vw, 54vw" fetchpriority="high" />
    @endif
    <link rel="stylesheet" href="{{ asset('css/adrin.css') }}?v={{ @filemtime(public_path('css/adrin.css')) ?: 1 }}" />
    <link rel="stylesheet" href="{{ asset('css/adrin-gt.css') }}?v={{ @filemtime(public_path('css/adrin-gt.css')) ?: 1 }}" />
    @stack('styles')

    @if($metaEnabled)
    @php
        if (request()->filled('fbclid')) {
            session([
                'adrin_fbclid' => trim((string) request()->query('fbclid')),
                'adrin_fbclid_ts' => (int) round(microtime(true) * 1000),
            ]);
        }
        $metaAmPayload = isset($metaAdvancedMatching) && is_array($metaAdvancedMatching)
            ? $metaAdvancedMatching
            : (session('adrin_meta_am') ?: ['country' => 'ma', 'external_id' => session()->getId()]);
    @endphp
    <!-- Meta Pixel + First-Party _fbc Persistence + Advanced Matching -->
    <script>
      (function () {
        try {
          var params = new URLSearchParams(window.location.search);
          var fbclid = params.get('fbclid');
          if (fbclid) {
            var fbcVal = 'fb.1.' + Date.now() + '.' + fbclid;
            var exp = new Date(Date.now() + 90 * 24 * 60 * 60 * 1000).toUTCString();
            document.cookie = '_fbc=' + encodeURIComponent(fbcVal) + '; expires=' + exp + '; path=/; SameSite=Lax';
          }
        } catch (e) {}
      })();
      !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
      n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
      n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
      t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
      document,'script','https://connect.facebook.net/en_US/fbevents.js');
      fbq('init', '{{ e($settings['meta_pixel_id']) }}', @json($metaAmPayload));
      fbq('track', 'PageView');
    </script>
    @endif

    @if($tiktokEnabled)
    <!-- TikTok Pixel -->
    <script>
      !function (w, d, t) {
        w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];
        ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};
        for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);
        ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{};ttq._i[e]=[];ttq._i[e]._u=i;ttq._t=ttq._t||{};ttq._t[e]=+new Date;ttq._o=ttq._o||{};ttq._o[e]=n||{};
        var o=document.createElement("script");o.type="text/javascript";o.async=!0;o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
        ttq.load('{{ e($settings['tiktok_pixel_id']) }}');
        ttq.page();
      }(window, document, 'ttq');
    </script>
    @endif

    <script>
      window.ADRIN_CONFIG = {
        locale: @json($locale),
        csrf: @json(csrf_token()),
        routes: {
          csrf: @json(route('store.csrf')),
          cart: @json(route('cart.index')),
          cartAdd: @json(route('cart.add')),
          cartUpdate: @json(route('cart.update')),
          cartRemove: @json(route('cart.remove')),
          cartPromo: @json(route('cart.promo')),
          shipping: @json(route('store.shipping')),
          checkoutDraft: @json(route('checkout.draft')),
          checkoutCod: @json(route('checkout.cod')),
          search: @json(route('store.search')),
          track: @json(route('store.track')),
        }
      };
      window.adrinTrack = function(eventName, data = {}, eventId = null) {
        try {
          if (typeof window.fbq === 'function') {
            var payload = Object.assign({ currency: 'MAD' }, data);
            if (eventId) {
              window.fbq('track', eventName, payload, { eventID: String(eventId) });
            } else {
              window.fbq('track', eventName, payload);
            }
          }
          if (window.ttq && typeof window.ttq.track === 'function') {
            window.ttq.track(eventName, Object.assign({ currency: 'MAD' }, data));
          }
        } catch (e) {}
      };
    </script>
</head>
<body class="lang-{{ $locale }} {{ request()->routeIs('home') ? 'is-adrin-home' : '' }}">
    <!-- Animated Top Announcement Ticker -->
    <div class="announcement-bar" id="announcementBar">
        <div class="announcement-marquee" aria-label="Annonces ADRIN">
            @for($loopIdx = 0; $loopIdx < 2; $loopIdx++)
                <div class="announcement-loop" @if($loopIdx === 1) aria-hidden="true" @endif>
                    @foreach($annMessages as $msg)
                        <span>{{ $msg }}</span>
                        <span class="sep" aria-hidden="true">✦</span>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>

    <!-- Sticky Header -->
    <header class="site-header {{ $transparentHeader ? 'transparent' : 'solid' }}" id="siteHeader" data-transparent-mode="{{ $transparentHeader ? '1' : '0' }}">
        <div class="container header-grid">
            <div class="header-left">
                <button class="icon-trigger mobile-only" id="mobileNavBtn" aria-label="Menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
                        <path d="M3 8h18M3 16h14" stroke-linecap="square"/>
                    </svg>
                </button>
                <nav class="desktop-nav" aria-label="Navigation principale">
                    @if(request()->routeIs('home'))
                        <a href="#the-black-drop" class="nav-item">Collection</a>
                        <a href="#lifestyle" class="nav-item">Lookbook</a>
                        <a href="#materials" class="nav-item">Matières &amp; ADN</a>
                    @else
                        <a href="{{ route('collection.index') }}" class="nav-item">{{ $isRtl ? 'المجموعات' : 'Collections' }}</a>
                        <a href="{{ route('collection.index', ['line' => 'new']) }}" class="nav-item">{{ $isRtl ? 'وصلنا حديثاً' : 'Nouveautés' }}</a>
                        <a href="{{ route('home') }}#atelier" class="nav-item">{{ $isRtl ? 'مشغلنا' : 'Notre Atelier' }}</a>
                    @endif
                </nav>
            </div>

            <a href="{{ route('home') }}" class="brand-wordmark" aria-label="{{ $brandName }}" style="--logo-h-d:{{ $logoHeightDesktop }}px;--logo-h-m:{{ $logoHeightMobile }}px;">
                @if($useImageLogo && $brandLogoUrl)
                    <img src="{{ $brandLogoUrl }}" alt="{{ $brandName }}" class="brand-logo-img brand-logo-light" />
                    <img src="{{ $brandLogoDarkUrl }}" alt="{{ $brandName }}" class="brand-logo-img brand-logo-dark" />
                @else
                    <span>{{ $brandName }}</span>
                @endif
            </a>

            <div class="header-right">
                <button class="icon-trigger" id="searchOpenBtn" aria-label="Rechercher" type="button">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                    </svg>
                </button>
                <button class="bag-trigger" id="bagOpenBtn" aria-label="Panier" type="button">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
                        <path d="M5 9h14l1 12H4L5 9Z"/><path d="M9 9V6.5a3 3 0 0 1 6 0V9"/>
                    </svg>
                    <span class="bag-count" id="bagCount">0</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Drawer -->
    <aside class="mobile-drawer" id="mobileDrawer" aria-hidden="true">
        <div class="mobile-drawer-head">
            <img src="{{ $brandLogoUrl }}" alt="{{ $brandName }}" style="height:28px;width:auto;display:block;" />
            <button class="icon-trigger" id="mobileDrawerClose" aria-label="Fermer" type="button">✕</button>
        </div>
        <nav class="mobile-drawer-links">
            <a href="{{ route('home') }}">{{ $isRtl ? 'الرئيسية' : 'Accueil' }}</a>
            <a href="{{ route('collection.index') }}">{{ $isRtl ? 'المجموعات' : 'Collections' }}</a>
            <a href="{{ route('collection.index', ['line' => 'new']) }}">{{ $isRtl ? 'وصلنا حديثاً' : 'Nouveautés' }}</a>
            <a href="{{ route('home') }}#atelier">{{ $isRtl ? 'مشغلنا' : 'Notre Atelier' }}</a>
            <a href="{{ route('tracking') }}">{{ $isRtl ? 'تتبع الطلب' : 'Suivi de commande' }}</a>
            <a href="{{ route('legal.shipping') }}">{{ $isRtl ? 'التوصيل والاستبدال' : 'Livraison & Retours' }}</a>
            <a href="{{ route('legal.privacy') }}">{{ $isRtl ? 'سياسة الخصوصية' : 'Confidentialité' }}</a>
        </nav>
        <div class="mobile-drawer-foot">
            <p>Designed &amp; Crafted in Morocco</p>
            <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp Conciergerie</a>
        </div>
    </aside>

    <main>
        @yield('content')
    </main>

    <!-- Deep Espresso Luxury Footer -->
    <footer class="site-footer section-espresso">
        <div class="container">
            <div class="footer-top-statement">
                <div class="footer-wordmark">
                    <img src="{{ $brandLogoDarkUrl }}" alt="{{ $brandName }}" style="height:clamp(24px, 3.1vw, 36px);width:auto;display:block;" />
                    <span class="footer-gt-sub">BLACK ACTIVE LUXURY · MOVE YOUR OWN WAY.</span>
                </div>
                <p class="footer-tagline">
                    {{ $isRtl ? 'دار مغربية متخصصة في تصميم وصناعة حقائب عصرية فاخرة تجمع بين التصميم والوظيفة والحرية.' : 'Maison marocaine dédiée aux sacs contemporains — entre allure architecturale, mouvement et fonctionnalité.' }}
                </p>
            </div>

            <div class="footer-columns">
                <div>
                    <h4>Collection 001</h4>
                    <ul>
                        <li><a href="{{ route('collection.index', ['line' => 'signature']) }}">Signature &amp; Executive</a></li>
                        <li><a href="{{ route('collection.index', ['line' => 'motion']) }}">Motion &amp; Technical</a></li>
                        <li><a href="{{ route('collection.index', ['line' => 'craft']) }}">Craft &amp; Ribbed</a></li>
                        <li><a href="{{ route('collection.index') }}">Toute la Collection 001</a></li>
                    </ul>
                </div>
                <div>
                    <h4>{{ $isRtl ? 'السياسات والقانون' : 'Politiques & Légal' }}</h4>
                    <ul>
                        <li><a href="{{ route('legal.shipping') }}">{{ $isRtl ? 'التوصيل والاستبدال (7 أيام)' : 'Livraison & Retours' }}</a></li>
                        <li><a href="{{ route('legal.privacy') }}">{{ $isRtl ? 'سياسة الخصوصية' : 'Politique de confidentialité' }}</a></li>
                        <li><a href="{{ route('legal.terms') }}">{{ $isRtl ? 'الشروط والأحكام (CGV)' : 'Conditions générales (CGV)' }}</a></li>
                        <li><a href="{{ route('legal.imprint') }}">{{ $isRtl ? 'البيانات القانونية' : 'Mentions légales' }}</a></li>
                        <li><a href="{{ route('tracking') }}">{{ $isRtl ? 'تتبع الطلب' : 'Suivi de commande' }}</a></li>
                    </ul>
                </div>
                <div>
                    <h4>{{ $isRtl ? 'التواصل' : 'Contact' }}</h4>
                    <ul>
                        <li><a href="{{ $settings['instagram_url'] ?? 'https://instagram.com' }}" target="_blank" rel="noopener">Instagram · @adrin.maison</a></li>
                        <li><a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp · +{{ $whatsapp }}</a></li>
                        <li><span>{{ $isRtl ? 'التوصيل لجميع مدن المغرب خلال 24–72 ساعة · الدفع نقداً عند الاستلام.' : ($settings['policy_delivery'] ?? 'Livraison 24–72h au Maroc') }}</span></li>
                    </ul>
                </div>
                <div>
                    <h4>Expédition &amp; Règlement</h4>
                    <p class="footer-cod-note" style="margin-top:0;">Paiement à la livraison (MAD) partout au Maroc avec vérification du colis avant règlement.</p>
                    <p class="footer-cod-note">Échange simplifié sous 7 jours · Designed &amp; Crafted in Morocco.</p>
                </div>
            </div>

            <div class="footer-giant-mark" aria-hidden="true">ADRIN</div>

            <div class="footer-bottom">
                <span dir="ltr">© {{ date('Y') }} ADRIN · Designed &amp; Crafted in Morocco.</span>
                <span dir="ltr">FASHION · FUNCTION · FREEDOM</span>
            </div>
        </div>
    </footer>

    @php
        $defaultShipping = \App\Models\ShippingZone::resolveForCity(null);
        $defaultShippingFree = (bool) ($defaultShipping['is_free'] ?? false);
        $defaultShippingFee = (float) ($defaultShipping['fee'] ?? 35);
        $defaultShippingDays = $defaultShipping['estimated_days'] ?? '24–72h';
    @endphp

    <!-- Slide-Over Bag Drawer -->
    <div class="backdrop" id="drawerBackdrop" hidden></div>
    <aside class="bag-drawer" id="bagDrawer" aria-hidden="true">
        <div class="bag-drawer-head">
            <div>
                <span class="section-index">{{ $isRtl ? 'اختيارك' : 'VOTRE SÉLECTION' }}</span>
                <h3>{{ $isRtl ? 'حقيبة التسوق' : 'Panier ADRIN' }}</h3>
            </div>
            <button class="icon-trigger" id="bagCloseBtn" aria-label="Fermer" type="button">✕</button>
        </div>
        <div class="bag-drawer-body" id="bagItemsList"></div>
        <div class="bag-drawer-foot" id="bagFooter" hidden>
            <div style="display:flex;gap:0.45rem;margin-bottom:0.75rem;">
                <input type="text" id="bagPromoInput" aria-label="{{ $isRtl ? 'كود الخصم' : 'Code promo' }}" placeholder="{{ $isRtl ? 'كود الخصم (ADRIN10)' : 'Code promo (ADRIN10)' }}" style="flex:1;padding:0.5rem 0.7rem;border:1px solid var(--border-dark);background:#fff;font-size:0.82rem;" />
                <button type="button" id="bagPromoBtn" class="btn-editorial btn-outline-dark" style="padding:0.45rem 0.9rem;font-size:0.72rem;">OK</button>
            </div>
            <div class="bag-summary-row">
                <span>{{ $isRtl ? 'المجموع الفرعي' : 'Sous-total' }}</span>
                <strong id="bagSubtotal">0 MAD</strong>
            </div>
            <div class="bag-summary-row bag-discount-row" id="bagDiscountRow" hidden>
                <span>{{ $isRtl ? 'الخصم' : 'Remise' }}</span>
                <strong id="bagDiscount">-0 MAD</strong>
            </div>
            @if($defaultShippingFree)
                <p class="bag-shipping-note bag-shipping-free">
                    ✓ {{ $isRtl ? "التوصيل بالمجان ({$defaultShippingDays}) · الدفع نقداً عند الاستلام." : "Livraison GRATUITE ({$defaultShippingDays}) · Paiement à la livraison." }}
                </p>
            @else
                <p class="bag-shipping-note">{{ $isRtl ? 'يُحسب الشحن عند إدخال المدينة · الدفع عند الاستلام.' : 'Frais de livraison calculés à l’étape suivante · Paiement à la livraison.' }}</p>
            @endif
            <button class="btn-editorial btn-espresso btn-full" id="openCodCheckoutBtn" type="button">{{ $isRtl ? 'إتمام الطلب الآن' : 'Passer la commande' }}</button>
        </div>
    </aside>

    <!-- Upgraded High-Conversion Moroccan COD Checkout Modal -->
    <div class="modal-overlay cod-overlay" id="codModal" hidden>
        <div class="modal-surface cod-surface cod-v2" role="dialog" aria-modal="true" aria-labelledby="codModalTitle">
            <!-- Luxury Obsidian Header -->
            <div class="cod-v2-head">
                <div>
                    <span class="cod-v2-kicker">
                        <span class="cod-v2-dot"></span>
                        {{ $isRtl ? 'طلب سريع بدون حساب · 0 درهم مقدماً' : 'COMMANDE EXPRESS · 0 MAD À AVANCER' }}
                    </span>
                    <h2 class="cod-v2-title" id="codModalTitle">{{ $isRtl ? 'إتمام طلبك بكل أمان' : 'Finaliser votre commande' }}</h2>
                </div>
                <button class="cod-v2-close" id="codCloseBtn" aria-label="{{ $isRtl ? 'إغلاق' : 'Fermer' }}" type="button">✕</button>
            </div>

            <!-- Instant Trust & Security Strip -->
            <div class="cod-trust-bar">
                <div class="cod-trust-chip">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <span>{{ $isRtl ? 'بيانات آمنة 100%' : 'Données protégées' }}</span>
                </div>
                <div class="cod-trust-chip">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>{{ $isRtl ? 'فحص قبل الدفع' : 'Vérification à réception' }}</span>
                </div>
                <div class="cod-trust-chip">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <span>{{ $isRtl ? 'الدفع عند الاستلام' : 'Paiement à la livraison' }}</span>
                </div>
            </div>

            <div class="cod-v2-body">
                <!-- Dynamic Selected Product(s) Preview Card -->
                <div class="cod-product-preview" id="codRecapItems"></div>

                <!-- Dynamic Shipping & Free-Shipping Celebration Banner -->
                <div class="cod-shipping-notice {{ $defaultShippingFree ? 'is-free' : '' }}" id="codShippingNotice">
                    <div class="cod-shipping-left">
                        <span class="cod-shipping-icon" id="codShippingIcon">
                            @if($defaultShippingFree)
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6 9 17l-5-5"/></svg>
                            @else
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            @endif
                        </span>
                        <div>
                            <strong id="codShippingTitle">
                                {{ $defaultShippingFree ? ($isRtl ? 'التوصيل بالمجان مفعّل!' : 'Livraison OFFERTE !') : ($isRtl ? 'التوصيل السريع داخل المغرب' : 'Livraison rapide au Maroc') }}
                            </strong>
                            <span id="codShippingHint">
                                {{ $defaultShippingFree ? ($isRtl ? "توصيل مجاني إلى باب منزلك ({$defaultShippingDays})" : "Expédition offerte jusqu’à votre porte ({$defaultShippingDays})") : ($isRtl ? "توصيل سريع إلى جميع المدن ({$defaultShippingDays})" : "Expédition rapide partout au Maroc ({$defaultShippingDays})") }}
                            </span>
                        </div>
                    </div>
                    <span class="cod-shipping-badge {{ $defaultShippingFree ? 'is-free' : '' }}" id="codShippingBadge">
                        {{ $defaultShippingFree ? ($isRtl ? 'مجاني' : 'GRATUIT') : (number_format($defaultShippingFee, 0, ',', ' ') . ' MAD') }}
                    </span>
                </div>

                <form id="codForm" class="cod-form cod-v2-form">
                    <div class="cod-fields-grid">
                        <label class="cod-field">
                            <span class="cod-field-label">{{ $isRtl ? 'الاسم الكامل' : 'Nom complet' }} <em>*</em></span>
                            <div class="cod-input-wrap">
                                <svg class="cod-input-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <input type="text" id="codName" required autocomplete="name" placeholder="{{ $isRtl ? 'مثال: سلمى بناني' : 'Ex : Salma Bennani' }}" />
                            </div>
                        </label>

                        <label class="cod-field">
                            <span class="cod-field-label">{{ $isRtl ? 'رقم الهاتف (المغرب)' : 'Téléphone (Maroc)' }} <em>*</em></span>
                            <div class="cod-input-wrap">
                                <svg class="cod-input-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                <input type="tel" id="codPhone" required autocomplete="tel" dir="ltr" placeholder="06 XX XX XX XX" />
                            </div>
                        </label>
                    </div>

                    <div class="cod-fields-grid">
                        <label class="cod-field">
                            <span class="cod-field-label">{{ $isRtl ? 'المدينة' : 'Ville de livraison' }} <em>*</em></span>
                            <div class="cod-input-wrap">
                                <svg class="cod-input-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                <input type="text" id="codCity" required placeholder="{{ $isRtl ? 'الدار البيضاء، الرباط، مراكش...' : 'Casablanca, Rabat, Marrakech...' }}" autocomplete="address-level2" />
                            </div>
                        </label>

                        <label class="cod-field">
                            <span class="cod-field-label">{{ $isRtl ? 'عنوان التوصيل' : 'Adresse complète' }} <em>*</em></span>
                            <div class="cod-input-wrap">
                                <svg class="cod-input-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                <input type="text" id="codAddress" required autocomplete="street-address" placeholder="{{ $isRtl ? 'الحي، الشارع، رقم الإقامة...' : 'Quartier, rue, résidence...' }}" />
                            </div>
                        </label>
                    </div>

                    <!-- Progressive disclosure for optional delivery notes -->
                    <div class="cod-notes-toggle-wrap">
                        <button type="button" class="cod-notes-toggle" id="codNotesToggle">
                            <span>+ {{ $isRtl ? 'إضافة ملاحظة للموزع (اختياري)' : 'Ajouter une remarque pour le livreur (optionnel)' }}</span>
                        </button>
                        <div class="cod-field" id="codNotesWrap" hidden>
                            <div class="cod-input-wrap">
                                <svg class="cod-input-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                <input type="text" id="codNotes" placeholder="{{ $isRtl ? 'توقيت مناسب أو إشارة للموزع...' : 'Créneau horaire souhaité ou indication...' }}" />
                            </div>
                        </div>
                    </div>

                    <!-- Crisp Totals Recap Card -->
                    <div class="cod-recap-box cod-v2-recap">
                        <div class="recap-line">
                            <span>{{ $isRtl ? 'المجموع الفرعي' : 'Sous-total produits' }}</span>
                            <strong id="codSubtotal">0 MAD</strong>
                        </div>
                        <div class="recap-line cod-discount-row" id="codDiscountRow" hidden>
                            <span id="codDiscountLabel">{{ $isRtl ? 'الخصم' : 'Remise' }}</span>
                            <strong id="codDiscountVal">-0 MAD</strong>
                        </div>
                        <div class="recap-line">
                            <span>{{ $isRtl ? 'التوصيل' : 'Livraison' }} (<span id="codCityLabel">Maroc</span>)</span>
                            <strong id="codShippingFee" class="{{ $defaultShippingFree ? 'is-free-text' : '' }}">
                                {{ $defaultShippingFree ? ($isRtl ? 'مجاني · 0 MAD' : 'GRATUIT · 0 MAD') : (number_format($defaultShippingFee, 0, ',', ' ') . ' MAD') }}
                            </strong>
                        </div>
                        <div class="recap-line">
                            <span>{{ $isRtl ? 'طريقة الدفع' : 'Mode de règlement' }}</span>
                            <strong>{{ $isRtl ? 'نقداً عند الاستلام' : 'Espèces à la livraison' }}</strong>
                        </div>
                        <div class="recap-line total">
                            <span>{{ $isRtl ? 'الإجمالي عند الاستلام' : 'Total à payer à la réception' }}</span>
                            <strong id="codTotal">0 MAD</strong>
                        </div>
                    </div>

                    <div id="codErrorMsg" class="cod-error-box" role="alert" aria-live="assertive" hidden></div>

                    <button type="submit" class="btn-editorial btn-espresso btn-full cod-v2-submit" id="codSubmitBtn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span id="codSubmitLabel">{{ $isRtl ? 'تأكيد طلبي الآن' : 'Confirmer ma commande' }}</span>
                        <span class="cod-submit-price" id="codSubmitPrice"></span>
                    </button>

                    <p class="cod-security-foot">
                        {{ $isRtl ? 'لا حاجة لبطاقة بنكية · استبدال خلال 7 أيام · ' : 'Aucune carte bancaire requise · Échange sous 7 jours · ' }}
                        <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline;">{{ $isRtl ? 'سياسة الخصوصية' : 'Confidentialité' }}</a>
                        ·
                        <a href="{{ route('legal.shipping') }}" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline;">{{ $isRtl ? 'التوصيل والارجاع' : 'Livraison & Retours' }}</a>
                    </p>
                </form>
            </div>
        </div>
    </div>

    <!-- Search Modal -->
    <div class="modal-overlay" id="searchModal" hidden>
        <div class="modal-surface search-surface" role="dialog" aria-modal="true" aria-label="{{ $isRtl ? 'البحث في المتجر' : 'Rechercher sur ADRIN' }}">
            <div class="search-head">
                <input type="search" id="globalSearchInput" aria-label="{{ $isRtl ? 'ابحثي عن حقيبة أو مجموعة' : 'Rechercher un modèle ou une collection' }}" placeholder="{{ $isRtl ? 'ابحثي عن حقيبة أو مجموعة...' : 'Rechercher un modèle, une collection...' }}" />
                <button class="modal-x inline" id="searchCloseBtn" aria-label="{{ $isRtl ? 'إغلاق البحث' : 'Fermer la recherche' }}" type="button">✕</button>
            </div>
            <div class="search-results" id="globalSearchResults" aria-live="polite"></div>
        </div>
    </div>

    <!-- Full-Screen Lightbox -->
    <div class="lightbox-overlay" id="lightboxOverlay" hidden>
        <button class="lightbox-close" id="lightboxCloseBtn" aria-label="{{ $isRtl ? 'إغلاق الصورة' : 'Fermer l’aperçu' }}" type="button">✕</button>
        <img id="lightboxImg" src="" alt="ADRIN" />
    </div>

    <div class="toast-stack" id="toastStack" aria-live="polite"></div>

    <script defer src="{{ asset('js/adrin-store.js') }}?v={{ @filemtime(public_path('js/adrin-store.js')) ?: 1 }}"></script>
    @stack('scripts')
</body>
</html>
