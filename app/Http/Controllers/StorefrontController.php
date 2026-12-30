<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Color;
use App\Models\HomepageSection;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\Review;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class StorefrontController extends Controller
{
    public function home()
    {
        $payload = Cache::remember('adrin_home_payload', 300, function () {
            return [
                'products' => Product::with(['collection', 'variants.color'])
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(),
                'collections' => Collection::where('is_active', true)->orderBy('sort_order')->get(),
                'announcement' => HomepageSection::getBlock('announcement'),
                'hero' => HomepageSection::getBlock('hero_slides'),
                'atelier' => HomepageSection::getBlock('atelier'),
                'lifestyleSection' => HomepageSection::where('key', 'lifestyle_looks')->first(),
                'approvedReviews' => Review::where('is_approved', true)->latest()->take(6)->get(),
            ];
        });

        return view('storefront.home', $payload);
    }

    public function collection(Request $request)
    {
        $query = Product::with(['collection', 'variants.color'])->where('is_active', true);

        if ($request->filled('line') && $request->line !== 'all') {
            if ($request->line === 'new') {
                $query->where('is_new', true);
            } else {
                $query->whereHas('collection', fn ($q) => $q->where('slug', $request->line));
            }
        }

        if ($request->filled('color') && $request->color !== 'all') {
            $query->whereHas('variants.color', fn ($q) => $q->where('id', $request->color));
        }

        if ($request->boolean('available')) {
            $query->whereHas('variants', fn ($q) => $q->where('is_active', true)->where('stock_quantity', '>', 0));
        }

        if ($request->price === 'under-1450') {
            $query->where('price', '<', 1450);
        } elseif ($request->price === '1450-plus') {
            $query->where('price', '>=', 1450);
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->q);
            $query->where(function ($q) use ($term) {
                $q->where('name_fr', 'like', "%{$term}%")
                    ->orWhere('name_ar', 'like', "%{$term}%")
                    ->orWhere('subtitle_fr', 'like', "%{$term}%");
            });
        }

        match ($request->sort) {
            'price-asc' => $query->orderBy('price', 'asc'),
            'price-desc' => $query->orderBy('price', 'desc'),
            default => $query->orderBy('sort_order'),
        };

        $products = $query->get();
        $collections = Cache::remember(
            \App\Services\StoreCacheService::KEY_COLLECTIONS,
            600,
            fn () => Collection::where('is_active', true)->orderBy('sort_order')->get()
        );
        $colors = Cache::remember(
            \App\Services\StoreCacheService::KEY_COLORS,
            600,
            fn () => Color::orderBy('sort_order')->get()
        );

        return view('storefront.collection', compact('products', 'collections', 'colors'));
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);

        $pdpData = Cache::remember(\App\Services\StoreCacheService::pdpKey($product->slug), 600, function () use ($product) {
            $loaded = Product::with(['collection', 'variants.color', 'reviews'])
                ->findOrFail($product->id);

            $sameCategory = Product::with(['collection', 'variants.color'])
                ->where('is_active', true)
                ->where('id', '!=', $product->id)
                ->when($product->collection_id, fn ($q) => $q->where('collection_id', $product->collection_id))
                ->orderBy('sort_order')
                ->take(8)
                ->get();

            if ($sameCategory->count() >= 3) {
                $related = $sameCategory;
            } else {
                $excludeIds = $sameCategory->pluck('id')->push($product->id)->all();
                $fillers = Product::with(['collection', 'variants.color'])
                    ->where('is_active', true)
                    ->whereNotIn('id', $excludeIds)
                    ->orderBy('sort_order')
                    ->take(max(0, 6 - $sameCategory->count()))
                    ->get();
                $related = $sameCategory->concat($fillers)->values();
            }

            $productBundles = ProductBundle::activeForProduct($loaded);

            return compact('loaded', 'related', 'productBundles');
        });

        $product = $pdpData['loaded'];
        $related = $pdpData['related'];
        $productBundles = $pdpData['productBundles'] ?? collect();

        $viewContentEventId = 'vc_' . \Illuminate\Support\Str::uuid()->toString();
        app(\App\Services\MetaConversionsService::class)->deferEvent(
            eventName: 'ViewContent',
            eventId: $viewContentEventId,
            customData: [
                'content_ids' => [$product->slug],
                'content_name' => $product->name_fr,
                'content_type' => 'product',
                'value' => round((float) $product->price, 2),
            ],
            request: request()
        );

        return view('storefront.product', compact('product', 'related', 'productBundles', 'viewContentEventId'));
    }

    public function orderConfirmation(string $reference)
    {
        $order = Order::with('items')->where('reference', $reference)->firstOrFail();
        $metaAdvancedMatching = app(\App\Services\MetaConversionsService::class)->buildBrowserAdvancedMatching([
            'phone' => $order->customer_phone,
            'name' => $order->customer_name,
            'city' => $order->city,
            'external_id' => $order->customer_id ? "adrin_c_{$order->customer_id}" : $order->reference,
        ]);

        return view('storefront.order-confirmation', compact('order', 'metaAdvancedMatching'));
    }

    public function tracking(Request $request)
    {
        $order = null;
        $searched = trim((string) $request->query('ref', ''));
        if ($searched !== '') {
            $order = Order::with('items')->where('reference', strtoupper($searched))->first();
        }

        return view('storefront.tracking', compact('order', 'searched'));
    }

    public function legal(string $pageKey = 'privacy')
    {
        abort_unless(in_array($pageKey, ['privacy', 'shipping', 'terms', 'imprint'], true), 404);

        return view('storefront.legal', ['pageKey' => $pageKey]);
    }

    public function setLocale(Request $request, string $locale)
    {
        $request->session()->put('adrin_locale', 'fr');

        return redirect()->route('home');
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('adrin_sitemap_xml', 3600, function () {
            $products = Product::where('is_active', true)->get();
            return view('storefront.sitemap', compact('products'))->render();
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function searchApi(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::with('collection')
            ->where('is_active', true)
            ->when($q !== '', function ($query) use ($q) {
                $query->where('name_fr', 'like', "%{$q}%")
                    ->orWhere('name_ar', 'like', "%{$q}%")
                    ->orWhere('subtitle_fr', 'like', "%{$q}%");
            })
            ->orderBy('sort_order')
            ->take(8)
            ->get()
            ->map(fn (Product $p) => [
                'name' => $p->localized('name', app()->getLocale()),
                'subtitle' => $p->localized('subtitle', app()->getLocale()),
                'price' => (float) $p->price,
                'url' => route('product.show', $p->slug),
                'image' => $p->imageUrl($p->primary_image),
            ]);

        return response()->json(['results' => $products]);
    }

    public function storeReview(Request $request, Product $product)
    {
        // Silent honeypot anti-spam check
        if (filled($request->input('website'))) {
            return response()->json([
                'ok' => true,
                'message' => app()->getLocale() === 'ar'
                    ? 'شكراً لكِ! سيتم نشر تقييمكِ بعد المراجعة.'
                    : 'Merci ! Votre avis sera publié après validation.',
            ]);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:6', 'max:800'],
        ]);

        \App\Models\Review::create([
            'product_id' => $product->id,
            'customer_name' => trim($validated['customer_name']),
            'city' => filled($validated['city'] ?? null) ? trim((string) $validated['city']) : null,
            'rating' => (int) $validated['rating'],
            'comment' => trim($validated['comment']),
            'is_verified' => false,
            'is_approved' => false,
        ]);

        return response()->json([
            'ok' => true,
            'message' => app()->getLocale() === 'ar'
                ? 'شكراً لكِ! تم استلام تقييمكِ وسيظهر على الموقع فور الموافقة عليه.'
                : 'Merci pour votre avis ! Il sera publié sur la fiche produit dès validation par notre équipe.',
        ], 201);
    }
}
