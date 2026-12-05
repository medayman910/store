<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\PageVisit;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TrafficAndFunnelWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $totalViews = PageVisit::whereIn('event_type', ['page_view', 'view_content'])->count();
        $uniqueSessions = PageVisit::distinct('session_id')->count('session_id');
        $todayViews = PageVisit::whereIn('event_type', ['page_view', 'view_content'])
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
        $addToCarts = PageVisit::where('event_type', 'add_to_cart')->count();
        $checkouts = PageVisit::where('event_type', 'initiate_checkout')->count();
        $ordersCount = Order::count();
        $convRate = $uniqueSessions > 0 ? round(($ordersCount / $uniqueSessions) * 100, 2) : 0;
        $mobileViews = PageVisit::where('device_type', 'mobile')->count();
        $mobileShare = $totalViews > 0 ? round(($mobileViews / max(1, PageVisit::count())) * 100) : 0;

        return [
            Stat::make('Visites & Pages vues', (string) $totalViews)
                ->description("Aujourd’hui : {$todayViews} · Sessions uniques : {$uniqueSessions}")
                ->color('info'),

            Stat::make('Ajouts au panier', (string) $addToCarts)
                ->description("Checkouts initiés : {$checkouts}")
                ->color('primary'),

            Stat::make('Taux de conversion', "{$convRate}%")
                ->description("{$ordersCount} commande(s) / {$uniqueSessions} visiteur(s)")
                ->color('success'),

            Stat::make('Part Mobile', "{$mobileShare}%")
                ->description('Suivi trafic temps réel ADRIN')
                ->color('gray'),
        ];
    }
}
