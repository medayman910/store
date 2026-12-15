<?php

namespace App\Http\Middleware;

use App\Models\PageVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackStorefrontVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $request->isMethod('GET')
            && ! $request->ajax()
            && ! $request->is('admin*', 'livewire*', 'api*', 'sitemap.xml', 'storage*', 'images*', 'build*')
        ) {
            $ua = strtolower((string) $request->userAgent());
            if (! str_contains($ua, 'bot') && ! str_contains($ua, 'crawler')) {
                $isMobile = str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone');
                $product = $request->route('product');

                $visitData = [
                    'session_id' => $request->session()->getId(),
                    'path' => '/' . ltrim($request->path(), '/'),
                    'route_name' => $request->route()?->getName(),
                    'product_id' => is_object($product) ? $product->id : null,
                    'event_type' => is_object($product) ? 'view_content' : 'page_view',
                    'referrer' => $request->headers->get('referer'),
                    'device_type' => $isMobile ? 'mobile' : 'desktop',
                    'ip_hash' => hash('sha256', (string) $request->ip() . config('app.key')),
                    'created_at' => now(),
                ];

                defer(static function () use ($visitData): void {
                    try {
                        PageVisit::create($visitData);
                    } catch (\Throwable) {
                        // Never interrupt storefront rendering for analytics
                    }
                })->name('track-storefront-visit');
            }
        }

        return $response;
    }
}
