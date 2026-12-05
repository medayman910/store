<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\Order;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Historique des commandes précédentes';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('items')->latest())
            ->recordTitleAttribute('reference')
            ->columns([
                TextColumn::make('reference')->label('Référence')->weight('bold')->searchable(),
                TextColumn::make('order_type')
                    ->label('Canal')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Order::ORDER_TYPES[$state ?? 'web_cod'] ?? $state),
                TextColumn::make('items_summary')
                    ->label('Produits commandés')
                    ->state(fn (Order $record) => $record->items_summary ?: '—')
                    ->wrap(),
                TextColumn::make('city')->label('Ville'),
                TextColumn::make('total')->label('Total COD')->suffix(' MAD')->weight('bold'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => Order::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i'),
            ]);
    }
}
