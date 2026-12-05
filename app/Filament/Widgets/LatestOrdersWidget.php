<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrdersWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Dernières commandes COD';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest()->limit(8))
            ->columns([
                TextColumn::make('reference')->label('Référence')->weight('bold')->searchable(),
                TextColumn::make('customer_name')->label('Client'),
                TextColumn::make('customer_phone')->label('Téléphone'),
                TextColumn::make('city')->label('Ville'),
                TextColumn::make('total')->label('Total COD')->suffix(' MAD')->weight('bold'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => Order::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('created_at')->label('Date')->since(),
            ]);
    }
}
