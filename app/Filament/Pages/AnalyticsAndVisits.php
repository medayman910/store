<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PageVisit;
use App\Models\Product;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class AnalyticsAndVisits extends Page
{
    protected string $view = 'filament.pages.analytics-and-visits';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Commerce & COD';

    protected static ?string $navigationLabel = 'Statistiques & Visites';

    protected static ?string $title = 'Statistiques, Trafic & Visiteurs en direct';

    protected static ?int $navigationSort = 4;

    public string $period = '7d';

    public function setPeriod(string $period): void
    {
        if (in_array($period, ['today', '7d', '30d', 'all'], true)) {
            $this->period = $period;
        }
    }

    protected function periodStart(): ?Carbon
    {
        return match ($this->period) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(6)->startOfDay(),
            '30d' => now()->subDays(29)->startOfDay(),
            default => null,
        };
    }

    protected function classifySource(?string $referrer): string
    {
        if (blank($referrer)) {
            return 'Accès Direct';
        }

        $host = strtolower((string) parse_url($referrer, PHP_URL_HOST));
        if ($host === '' || str_contains($host, 'adrin.ma') || str_contains($host, 'adrin.store') || str_contains($host, '127.0.0.1') || str_contains($host, 'localhost')) {
            return 'Accès Direct / Interne';
        }
        if (str_contains($host, 'instagram')) {
            return 'Instagram';
        }
        if (str_contains($host, 'facebook') || str_contains($host, 'fb.com')) {
            return 'Facebook / Meta';
        }
        if (str_contains($host, 'tiktok')) {
            return 'TikTok';
        }
        if (str_contains($host, 'google')) {
            return 'Google Search';
        }
        if (str_contains($host, 'whatsapp') || str_contains($host, 'wa.me')) {
            return 'WhatsApp';
        }
        if (str_contains($host, 'youtube') || str_contains($host, 'youtu.be')) {
            return 'YouTube';
        }

        return preg_replace('/^www\./', '', $host);
    }

    public function getViewData(): array
    {
        $start = $this->periodStart();

        // 1. Live Active Visitors right now (distinct sessions active in the last 5 minutes)
        $liveWindow = now()->subMinutes(5);
        $liveVisitors = PageVisit::where('created_at', '>=', $liveWindow)
            ->distinct('session_id')
            ->count('session_id');

        $liveActivePages = PageVisit::where('created_at', '>=', $liveWindow)
            ->select('path', DB::raw('COUNT(DISTINCT session_id) as active_sessions'))
            ->groupBy('path')
            ->orderByDesc('active_sessions')
            ->limit(4)
            ->get();

        $visitQuery = PageVisit::query()->when($start, fn ($q) => $q->where('created_at', '>=', $start));
        $orderQuery = Order::query()->when($start, fn ($q) => $q->where('created_at', '>=', $start));

        $pageViews = (clone $visitQuery)->whereIn('event_type', ['page_view', 'view_content'])->count();
        $uniqueVisitors = (clone $visitQuery)->distinct('session_id')->count('session_id');
        $addToCarts = (clone $visitQuery)->where('event_type', 'add_to_cart')->count();
        $checkouts = (clone $visitQuery)->where('event_type', 'initiate_checkout')->count();
        $mobileCount = (clone $visitQuery)->where('device_type', 'mobile')->count();
        $totalEvents = max(1, (clone $visitQuery)->count());
        $mobileShare = round(($mobileCount / $totalEvents) * 100);

        $ordersCount = (clone $orderQuery)->count();
        $revenue = (float) (clone $orderQuery)->whereNotIn('status', ['annulee', 'retournee'])->sum('total');
        $conversionRate = $uniqueVisitors > 0 ? round(($ordersCount / $uniqueVisitors) * 100, 1) : 0;

        // 2. Top Traffic Sources report
        $rawReferrers = (clone $visitQuery)
            ->whereIn('event_type', ['page_view', 'view_content'])
            ->pluck('referrer');

        $sourceCounts = [];
        foreach ($rawReferrers as $ref) {
            $label = $this->classifySource($ref);
            $sourceCounts[$label] = ($sourceCounts[$label] ?? 0) + 1;
        }
        arsort($sourceCounts);
        $totalSourceHits = max(1, array_sum($sourceCounts));
        $topSources = collect($sourceCounts)
            ->take(7)
            ->map(fn ($count, $label) => [
                'source' => $label,
                'visits' => $count,
                'share' => round(($count / $totalSourceHits) * 100, 1),
            ])
            ->values();

        // 7-day chart series
        $dailySeries = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dayStart = $day->copy()->startOfDay();
            $dayEnd = $day->copy()->endOfDay();
            $dailySeries[] = [
                'label' => $day->format('d/m'),
                'visits' => PageVisit::whereIn('event_type', ['page_view', 'view_content'])->whereBetween('created_at', [$dayStart, $dayEnd])->count(),
                'orders' => Order::whereBetween('created_at', [$dayStart, $dayEnd])->count(),
            ];
        }
        $maxDailyVisits = max(1, ...array_column($dailySeries, 'visits'));

        // 3. Most Viewed Products report
        $topProducts = Product::with('collection')
            ->where('is_active', true)
            ->get()
            ->map(function (Product $p) use ($start) {
                $views = PageVisit::where('product_id', $p->id)
                    ->where('event_type', 'view_content')
                    ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                    ->count();
                $carts = PageVisit::where('product_id', $p->id)
                    ->where('event_type', 'add_to_cart')
                    ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                    ->count();
                $sold = OrderItem::where('product_id', $p->id)
                    ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                    ->sum('quantity');

                return [
                    'name' => $p->name_fr,
                    'thumb' => $p->imageUrl($p->primary_image),
                    'collection' => $p->collection?->name_fr ?? '—',
                    'views' => $views,
                    'carts' => $carts,
                    'sold' => (int) $sold,
                    'price' => (float) $p->price,
                    'stock' => $p->total_stock,
                ];
            })
            ->sortByDesc(fn ($r) => [$r['views'], $r['sold']])
            ->values();
        $maxProdViews = max(1, (int) ($topProducts->max('views') ?? 1));

        // 4. Top Moroccan Cities report
        $topCitiesRaw = Order::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->select('city', DB::raw('COUNT(*) as orders_count'), DB::raw('SUM(total) as total_revenue'))
            ->groupBy('city')
            ->orderByDesc('orders_count')
            ->limit(8)
            ->get();
        $totalCityOrders = max(1, (int) $topCitiesRaw->sum('orders_count'));
        $topCities = $topCitiesRaw->map(fn ($c) => [
            'city' => $c->city ?: 'Non précisée',
            'orders_count' => (int) $c->orders_count,
            'share' => round(((int) $c->orders_count / $totalCityOrders) * 100, 1),
            'total_revenue' => (float) $c->total_revenue,
        ]);

        // Recent live visits & funnel events
        $recentVisits = PageVisit::with('product')
            ->latest('created_at')
            ->limit(20)
            ->get();

        return compact(
            'liveVisitors', 'liveActivePages', 'topSources', 'maxProdViews',
            'pageViews', 'uniqueVisitors', 'addToCarts', 'checkouts', 'mobileShare',
            'ordersCount', 'revenue', 'conversionRate', 'dailySeries', 'maxDailyVisits',
            'topProducts', 'topCities', 'recentVisits'
        );
    }
}
