<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $activeOrders = Order::whereNull('archived_at');

        $pendingConfirm = (clone $activeOrders)
            ->whereIn('commercial_status', ['new', 'confirmation_pending'])
            ->count();

        $totalNonCancelled = (clone $activeOrders)
            ->where('commercial_status', '!=', 'cancelled')
            ->count();
        $confirmedCount = (clone $activeOrders)
            ->whereIn('commercial_status', ['confirmed', 'completed'])
            ->count();
        $confirmRate = $totalNonCancelled > 0 ? round(($confirmedCount / $totalNonCancelled) * 100) : 0;

        $inAtelier = (clone $activeOrders)
            ->where('commercial_status', 'confirmed')
            ->where('logistics_status', 'not_shipped')
            ->count();

        $inTransit = (clone $activeOrders)
            ->whereIn('logistics_status', ['pickup_pending', 'shipped', 'in_transit', 'out_for_delivery'])
            ->count();

        $deliveredRevenue = (float) Order::where('logistics_status', 'delivered')->sum('total');
        $codPendingSettlement = (float) Order::where('logistics_status', 'delivered')
            ->whereIn('financial_status', ['unpaid', 'cod_collected', 'settlement_pending'])
            ->sum('total');

        return [
            Stat::make('À confirmer (COD)', (string) $pendingConfirm)
                ->description("Taux confirmation : {$confirmRate}%")
                ->color($pendingConfirm > 0 ? 'warning' : 'success'),

            Stat::make('Atelier & Préparation', (string) $inAtelier)
                ->description('Confirmées en attente d’expédition')
                ->color('primary'),

            Stat::make('En livraison', (string) $inTransit)
                ->description('Colis pris en charge transporteur')
                ->color('info'),

            Stat::make('CA Livré', number_format($deliveredRevenue, 0, ',', ' ') . ' MAD')
                ->description('COD à rapprocher : ' . number_format($codPendingSettlement, 0, ',', ' ') . ' MAD')
                ->color('success'),
        ];
    }
}
