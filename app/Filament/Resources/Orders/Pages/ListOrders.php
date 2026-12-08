<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nouvelle commande'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Toutes')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('archived_at'))
                ->badge(Order::whereNull('archived_at')->count()),

            'pending' => Tab::make('À confirmer')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('archived_at')->whereIn('commercial_status', ['new', 'confirmation_pending']))
                ->badge(Order::whereNull('archived_at')->whereIn('commercial_status', ['new', 'confirmation_pending'])->count())
                ->badgeColor('warning'),

            'confirmed' => Tab::make('Confirmées')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('archived_at')->where('commercial_status', 'confirmed')->where('logistics_status', 'not_shipped'))
                ->badge(Order::whereNull('archived_at')->where('commercial_status', 'confirmed')->where('logistics_status', 'not_shipped')->count())
                ->badgeColor('primary'),

            'shipping' => Tab::make('En livraison')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('archived_at')->whereIn('logistics_status', ['pickup_pending', 'shipped', 'in_transit', 'out_for_delivery']))
                ->badge(Order::whereNull('archived_at')->whereIn('logistics_status', ['pickup_pending', 'shipped', 'in_transit', 'out_for_delivery'])->count())
                ->badgeColor('info'),

            'delivered' => Tab::make('Livrées')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('archived_at')->where('logistics_status', 'delivered'))
                ->badge(Order::whereNull('archived_at')->where('logistics_status', 'delivered')->count())
                ->badgeColor('success'),

            'incidents' => Tab::make('Refus / Retours')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('archived_at')->whereIn('logistics_status', ['refused', 'failed', 'returned']))
                ->badge(Order::whereNull('archived_at')->whereIn('logistics_status', ['refused', 'failed', 'returned'])->count())
                ->badgeColor('danger'),

            'archived' => Tab::make('Archivées')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('archived_at'))
                ->badge(Order::whereNotNull('archived_at')->count())
                ->badgeColor('gray'),
        ];
    }
}
