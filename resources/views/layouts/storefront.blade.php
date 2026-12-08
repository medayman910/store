@php
    use App\Models\HomepageSection;
    use App\Models\StoreSetting;
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $settings = StoreSetting::allAsMap();
    $annBlock = HomepageSection::getBlock('announcement');
    $annMessages = $isRtl
        ? ($annBlock['messages_ar'] ?? ['التوصيل لجميع مدن المغرب', 'الدفع عند الاستلام', 'صُممت وصُنعت في المغرب'])
        : ($annBlock['messages_fr'] ?? ['Livraison partout au Maroc', 'Paiement à la livraison', 'Designed & Crafted in Morocco']);
    $whatsapp = preg_replace('/[^0-9]/', '', $settings['whatsapp_number'] ?? '212600000000');
    $metaEnabled = ($settings['meta_pixel_enabled'] ?? '0') === '1' && filled($settings['meta_pixel_id'] ?? '');
    $tiktokEnabled = ($settings['tiktok_pixel_enabled'] ?? '0') === '1' && filled($settings['tiktok_pixel_id'] ?? '');
    $transparentHeader = request()->routeIs('home');
    $brandName = $settings['brand_name'] ?? 'ADRIN';
    $useImageLogo = ($settings['use_image_logo'] ?? '0') === '1';
    $resolveMedia = function (?string $path, ?string $fallback = null): ?string {
        if (!filled($path)) return $fallback;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) return $path;
        if (str_starts_with($path, 'images/')) return asset($path);
        return asset('storage/' . ltrim($path, '/'));
    };
    $brandLogoUrl = $resolveMedia($settings['brand_logo'] ?? null);
    $brandLogoDarkUrl = $resolveMedia($settings['brand_logo_dark'] ?? null, $brandLogoUrl);
    $brandMonogramUrl = $resolveMedia($settings['brand_monogram'] ?? null, asset('images/adrin/adrin-monogram.png'));
    $logoHeightDesktop = max(16, min(72, (int) ($settings['brand_logo_height_desktop'] ?? 30)));
    $logoHeightMobile = max(16, min(56, (int) ($settings['brand_logo_height_mobile'] ?? 24)));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', $settings['seo_title'] ?? 'ADRIN — L’élégance en volume | Designed & Crafted in Morocco')</title>
    <meta name="description" content="@yield('meta_description', $settings['seo_description'] ?? 'Maison marocaine indépendante de sacs cabas sculpturaux.')" />
    <meta property="og:title" content="@yield('title', $settings['seo_title'] ?? 'ADRIN')" />
    <meta property="og:description" content="@yield('meta_description', $settings['seo_description'] ?? '')" />
    <meta property="og:type" content="@yield('og_type', 'website')" />
    <meta property="og:image" content="@yield('og_image', asset('images/adrin/adrin-hero.jpg'))" />
    @stack('structured_data')

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Instrument+Serif:ital@0;1&family=Outfit:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    @if(request()->routeIs('home'))
        <link rel="preload" as="image" href="{{ asset('images/adrin/hero-campaign-1.jpg') }}" fetchpriority="high" />
    @endif
    <link rel="stylesheet" href="{{ asset('css/adrin.css') }}?v={{ @filemtime(public_path('css/adrin.css')) ?: 1 }}" />
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    @if($metaEnabled)
    <!-- Meta Pixel -->
    <script>
      !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
      n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
      n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
      t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
      document,'script','https://connect.facebook.net/en_US/fbevents.js');
      fbq('init', '{{ e($settings['meta_pixel_id']) }}');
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
          cart: @json(route('cart.index')),
          cartAdd: @json(route('cart.add')),
          cartUpdate: @json(route('cart.update')),
          cartRemove: @json(route('cart.remove')),
          cartPromo: @json(route('cart.promo')),
          shipping: @json(route('store.shipping')),
          checkoutCod: @json(route('checkout.cod')),
          search: @json(route('store.search')),
          track: @json(route('store.track')),
        }
      };
      window.adrinTrack = function(eventName, data = {}) {
        try {
          if (typeof window.fbq === 'function') {
            window.fbq('track', eventName, Object.assign({ currency: 'MAD' }, data));
          }
          if (window.ttq && typeof window.ttq.track === 'function') {
            window.ttq.track(eventName, Object.assign({ currency: 'MAD' }, data));
          }
        } catch (e) {}
      };
    </script>
</head>
<body class="lang-{{ $locale }}">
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
                    <a href="{{ route('collection.index') }}" class="nav-item">{{ $isRtl ? 'المجموعات' : 'Collections' }}</a>
                    <a href="{{ route('collection.index', ['line' => 'new']) }}" class="nav-item">{{ $isRtl ? 'وصلنا حديثاً' : 'Nouveautés' }}</a>
                    <a href="{{ route('home') }}#atelier" class="nav-item">{{ $isRtl ? 'مشغلنا' : 'Notre Atelier' }}</a>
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
                <a href="{{ route('locale.switch', $isRtl ? 'fr' : 'ar') }}" class="lang-switch" aria-label="Changer de langue">
                    <span class="lang-pill">{{ $isRtl ? 'FR' : 'AR' }}</span>
                </a>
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
            <span class="brand-wordmark small">ADRIN</span>
            <button class="icon-trigger" id="mobileDrawerClose" aria-label="Fermer" type="button">✕</button>
        </div>
        <nav class="mobile-drawer-links">
            <a href="{{ route('home') }}">{{ $isRtl ? 'الرئيسية' : 'Accueil' }}</a>
            <a href="{{ route('collection.index') }}">{{ $isRtl ? 'المجموعات' : 'Collections' }}</a>
            <a href="{{ route('collection.index', ['line' => 'new']) }}">{{ $isRtl ? 'وصلنا حديثاً' : 'Nouveautés' }}</a>
            <a href="{{ route('home') }}#atelier">{{ $isRtl ? 'مشغلنا' : 'Notre Atelier' }}</a>
            <a href="{{ route('tracking') }}">{{ $isRtl ? 'تتبع الطلب' : 'Suivi de commande' }}</a>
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
                <div class="footer-wordmark">ADRIN</div>
                <p class="footer-tagline">
                    {{ $isRtl ? 'L’élégance en volume — دار مغربية للحقائب المعاصرة، مصممة ومشغولة في المغرب.' : 'L’élégance en volume — Maison marocaine de maroquinerie contemporaine, dessinée et façonnée au Maroc.' }}
                </p>
            </div>

            <div class="footer-columns">
                <div>
                    <h4>{{ $isRtl ? 'المجموعات' : 'Collections' }}</h4>
                    <ul>
                        <li><a href="{{ route('collection.index', ['line' => 'classic']) }}">Classic Tote</a></li>
                        <li><a href="{{ route('collection.index', ['line' => 'wave']) }}">Wave Tote</a></li>
                        <li><a href="{{ route('collection.index', ['line' => 'pillow']) }}">Pillow Tote</a></li>
                        <li><a href="{{ route('collection.index', ['line' => 'sculpt']) }}">Sculpt Fold</a></li>
                    </ul>
                </div>
                <div>
                    <h4>{{ $isRtl ? 'الدار والخدمات' : 'Maison & Services' }}</h4>
                    <ul>
                        <li><a href="{{ route('home') }}#atelier">{{ $isRtl ? 'مشغلنا' : 'Notre Atelier' }}</a></li>
                        <li><a href="{{ route('tracking') }}">{{ $isRtl ? 'تتبع الطلب' : 'Suivi de commande' }}</a></li>
                        <li><a href="{{ url('/admin') }}">{{ $isRtl ? 'لوحة الإدارة' : 'Espace Atelier' }}</a></li>
                    </ul>
                </div>
                <div>
                    <h4>{{ $isRtl ? 'التواصل' : 'Contact' }}</h4>
                    <ul>
                        <li><a href="{{ $settings['instagram_url'] ?? 'https://instagram.com' }}" target="_blank" rel="noopener">Instagram · @adrin.maison</a></li>
                        <li><a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp · +{{ $whatsapp }}</a></li>
                        <li><span>{{ $settings['policy_delivery'] ?? 'Livraison 24–72h au Maroc' }}</span></li>
                    </ul>
                </div>
                <div>
                    <h4>{{ $isRtl ? 'اللغة' : 'Langue' }}</h4>
                    <div class="footer-lang-pills">
                        <a href="{{ route('locale.switch', 'fr') }}" class="footer-lang-btn {{ !$isRtl ? 'active' : '' }}">Français</a>
                        <a href="{{ route('locale.switch', 'ar') }}" class="footer-lang-btn {{ $isRtl ? 'active' : '' }}">العربية</a>
                    </div>
                    <p class="footer-cod-note">{{ $isRtl ? 'الدفع نقداً عند الاستلام (MAD) في جميع مدن المغرب.' : 'Paiement à la livraison (MAD) partout au Maroc.' }}</p>
                </div>
            </div>

            <div class="footer-giant-mark" aria-hidden="true">ADRIN</div>

            <div class="footer-bottom">
                <span>© {{ date('Y') }} ADRIN. Designed &amp; Crafted in Morocco.</span>
                <span>Volume &amp; Purpose — Contemporary Moroccan House</span>
            </div>
        </div>
    </footer>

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
                <input type="text" id="bagPromoInput" placeholder="{{ $isRtl ? 'كود الخصم (ADRIN10)' : 'Code promo (ADRIN10)' }}" style="flex:1;padding:0.5rem 0.7rem;border:1px solid var(--border-dark);background:#fff;font-size:0.82rem;" />
                <button type="button" id="bagPromoBtn" class="btn-editorial btn-outline-dark" style="padding:0.45rem 0.9rem;font-size:0.72rem;">OK</button>
            </div>
            <div class="bag-summary-row">
                <span>{{ $isRtl ? 'المجموع الفرعي' : 'Sous-total' }}</span>
                <strong id="bagSubtotal">0 MAD</strong>
            </div>
            <div class="bag-summary-row" id="bagDiscountRow" hidden style="color:#5B2333;">
                <span>{{ $isRtl ? 'الخصم' : 'Remise' }}</span>
                <strong id="bagDiscount">-0 MAD</strong>
            </div>
            <p class="bag-shipping-note">{{ $isRtl ? 'يُحسب الشحن عند إدخال المدينة · الدفع عند الاستلام.' : 'Frais de livraison calculés à l’étape suivante · Paiement à la livraison.' }}</p>
            <button class="btn-editorial btn-espresso btn-full" id="openCodCheckoutBtn" type="button">{{ $isRtl ? 'إتمام الطلب الآن' : 'Passer la commande' }}</button>
        </div>
    </aside>

    <!-- Moroccan COD Checkout Modal (Free-text City + External Shipping Notice) -->
    <div class="modal-overlay" id="codModal" hidden>
        <div class="modal-surface cod-surface" role="dialog" aria-modal="true">
            <button class="modal-x" id="codCloseBtn" aria-label="Fermer" type="button">✕</button>
            <span class="section-index">{{ $isRtl ? 'طلب سريع بدون حساب · المغرب' : 'COMMANDE SANS COMPTE · MAROC' }}</span>
            <h2 class="editorial-h2">{{ $isRtl ? 'الدفع عند الاستلام' : 'Paiement à la livraison' }}</h2>

            <form id="codForm" class="cod-form">
                <div class="cod-fields-grid">
                    <label>{{ $isRtl ? 'الاسم الكامل *' : 'Nom complet *' }}
                        <input type="text" id="codName" required placeholder="{{ $isRtl ? 'مثال: سلمى بناني' : 'Ex : Salma Bennani' }}" />
                    </label>
                    <label>{{ $isRtl ? 'رقم الهاتف *' : 'Téléphone (Maroc) *' }}
                        <input type="tel" id="codPhone" required placeholder="06 XX XX XX XX" />
                    </label>
                </div>

                <div class="cod-fields-grid">
                    <label>{{ $isRtl ? 'المدينة *' : 'Ville de livraison *' }}
                        <input type="text" id="codCity" required placeholder="{{ $isRtl ? 'اكتبي مدينتك (الدار البيضاء، الرباط...)' : 'Ex : Casablanca, Rabat, Marrakech...' }}" autocomplete="address-level2" />
                    </label>
                    <label>{{ $isRtl ? 'عنوان التوصيل *' : 'Adresse de livraison *' }}
                        <input type="text" id="codAddress" required placeholder="{{ $isRtl ? 'الحي، الشارع، الإقامة...' : 'Quartier, rue, résidence...' }}" />
                    </label>
                </div>

                <label>{{ $isRtl ? 'ملاحظات (اختياري)' : 'Remarques (optionnel)' }}
                    <input type="text" id="codNotes" placeholder="{{ $isRtl ? 'توقيت مناسب أو إشارة للموزع' : 'Créneau souhaité ou indication livreur' }}" />
                </label>

                <!-- Shipping clearly displayed outside input fields -->
                <div class="cod-shipping-notice" id="codShippingNotice">
                    <div>
                        <strong>{{ $isRtl ? 'التوصيل داخل المغرب' : 'Livraison au Maroc' }}</strong>
                        <span id="codShippingHint">{{ $isRtl ? 'الدار البيضاء: 25 MAD · باقي المدن: 35 MAD (24–72 ساعة)' : 'Casablanca : 25 MAD · Autres villes : 35 MAD (24–72h)' }}</span>
                    </div>
                    <span class="cod-shipping-badge" id="codShippingBadge">35 MAD</span>
                </div>

                <div class="cod-recap-box">
                    <div id="codRecapItems"></div>
                    <div class="recap-line">
                        <span>{{ $isRtl ? 'المجموع الفرعي' : 'Sous-total produits' }}</span>
                        <strong id="codSubtotal">0 MAD</strong>
                    </div>
                    <div class="recap-line">
                        <span>{{ $isRtl ? 'الشحن' : 'Livraison' }} (<span id="codCityLabel">Maroc</span>)</span>
                        <strong id="codShippingFee">35 MAD</strong>
                    </div>
                    <div class="recap-line">
                        <span>{{ $isRtl ? 'طريقة الدفع' : 'Paiement' }}</span>
                        <strong>{{ $isRtl ? 'الدفع نقداً عند الاستلام' : 'Paiement à la livraison (Espèces)' }}</strong>
                    </div>
                    <div class="recap-line total">
                        <span>{{ $isRtl ? 'الإجمالي عند الاستلام' : 'Total à payer à la réception' }}</span>
                        <strong id="codTotal">0 MAD</strong>
                    </div>
                </div>

                <div id="codErrorMsg" style="color:#8b1e24;font-size:0.84rem;" hidden></div>
                <button type="submit" class="btn-editorial btn-espresso btn-full" id="codSubmitBtn">{{ $isRtl ? 'تأكيد طلبي' : 'Confirmer ma commande' }}</button>
            </form>
        </div>
    </div>

    <!-- Search Modal -->
    <div class="modal-overlay" id="searchModal" hidden>
        <div class="modal-surface search-surface" role="dialog" aria-modal="true">
            <div class="search-head">
                <input type="search" id="globalSearchInput" placeholder="{{ $isRtl ? 'ابحثي عن حقيبة أو مجموعة...' : 'Rechercher un modèle, une collection...' }}" />
                <button class="modal-x inline" id="searchCloseBtn" type="button">✕</button>
            </div>
            <div class="search-results" id="globalSearchResults"></div>
        </div>
    </div>

    <!-- Full-Screen Lightbox -->
    <div class="lightbox-overlay" id="lightboxOverlay" hidden>
        <button class="lightbox-close" id="lightboxCloseBtn" type="button">✕</button>
        <img id="lightboxImg" src="" alt="ADRIN" />
    </div>

    <div class="toast-stack" id="toastStack" aria-live="polite"></div>

    <script defer src="{{ asset('js/adrin-store.js') }}?v={{ @filemtime(public_path('js/adrin-store.js')) ?: 1 }}"></script>
    @stack('scripts')
</body>
</html>
