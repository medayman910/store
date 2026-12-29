<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\AdminCommandBanner;
use App\Filament\Widgets\LatestOrdersWidget;
use App\Filament\Widgets\StoreStatsOverview;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        FilamentView::registerRenderHook(
            'panels::head.end',
            fn (): HtmlString => new HtmlString(
                '<link rel="stylesheet" href="' . asset('css/adrin-admin.css') . '?v=' . (@filemtime(public_path('css/adrin-admin.css')) ?: 1) . '" />'
                . '<link rel="manifest" href="' . asset('manifest-admin.webmanifest') . '?v=' . (@filemtime(public_path('manifest-admin.webmanifest')) ?: 1) . '" />'
                . '<meta name="theme-color" content="#0A0A0A" />'
                . '<meta name="apple-mobile-web-app-capable" content="yes" />'
                . '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />'
                . '<meta name="apple-mobile-web-app-title" content="ADRIN Admin" />'
                . '<link rel="apple-touch-icon" href="' . asset('images/admin-pwa-icon-192.png') . '" />'
            )
        );

        FilamentView::registerRenderHook(
            'panels::user-menu.before',
            fn () => view('filament.components.admin-pwa-push')
        );

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('ADRIN')
            ->favicon(fn () => asset('favicon.svg') . '?v=' . (@filemtime(public_path('favicon.svg')) ?: 1))
            ->brandLogo(fn () => asset('images/adrin/adrin-logo-dark.png') . '?v=' . (@filemtime(public_path('images/adrin/adrin-logo-dark.png')) ?: 1))
            ->darkModeBrandLogo(fn () => asset('images/adrin/adrin-logo-light.png') . '?v=' . (@filemtime(public_path('images/adrin/adrin-logo-light.png')) ?: 1))
            ->brandLogoHeight('1.3rem')
            ->login()
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('15s')
            ->colors([
                'primary' => Color::hex('#B34D30'),
                'gray' => Color::Zinc,
            ])
            ->navigationGroups([
                'Commerce & COD',
                'Catalogue & Stock',
                'Boutique & Identité',
                'Boutique & Pixels',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                AdminCommandBanner::class,
                StoreStatsOverview::class,
                LatestOrdersWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
