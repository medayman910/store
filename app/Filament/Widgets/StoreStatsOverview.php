<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\ProductVariant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalOrders = Order::count();
        $newOrders = Order::whereIn('status', ['nouvelle', 'a_confirmer'])->count();
        $deliveredRevenue = (float) Order::where('status', 'livree')->sum('total');
        $grossRevenue = (float) Order::whereNotIn('status', ['annulee', 'retournee'])->sum('total');
        $estimatedProfit = (float) Order::whereNotIn('status', ['annulee', 'retournee'])
            ->get()
            ->sum(fn (Order $o) => $o->estimated_profit);
        $confirmedCount = Order::whereIn('status', ['confirmee', 'en_preparation', 'expediee', 'livree'])->count();
        $confirmRate = $totalOrders > 0 ? round(($confirmedCount / $totalOrders) * 100, 1) : 0;
        $lowStock = ProductVariant::where('is_active', true)->where('stock_quantity', '<=', 3)->count();

        return [
            Stat::make('Chiffre d’affaires actif', number_format($grossRevenue, 0, ',', ' ') . ' MAD')
                ->description('Livré : ' . number_format($deliveredRevenue, 0, ',', ' ') . ' MAD')
                ->color('primary'),

            Stat::make('Commandes', (string) $totalOrders)
                ->description("{$newOrders} à traiter · Confirmation {$confirmRate}%")
                ->color($newOrders > 0 ? 'warning' : 'success'),

            Stat::make('Marge estimée', number_format($estimatedProfit, 0, ',', ' ') . ' MAD')
                ->description('Calculée selon les coûts atelier')
                ->color('success'),

            Stat::make('Alertes stock faible', (string) $lowStock)
                ->description('Variantes ≤ 3 unités')
                ->color($lowStock > 0 ? 'danger' : 'success'),
        ];
    }
}
