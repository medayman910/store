<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name_fr')->label('Modèle')->searchable()->weight('bold'),
                TextColumn::make('collection.name_fr')->label('Collection')->badge(),
                TextColumn::make('price')->label('Prix')->suffix(' MAD')->sortable(),
                TextColumn::make('cost_price')->label('Coût')->suffix(' MAD'),
                TextColumn::make('total_stock')
                    ->label('Stock total')
                    ->state(fn (Product $record) => $record->total_stock)
                    ->badge()
                    ->color(fn (int $state) => $state > 3 ? 'success' : ($state > 0 ? 'warning' : 'danger')),
                IconColumn::make('allow_preorder')->label('Réservation')->boolean(),
                ToggleColumn::make('duo_offer_enabled')->label('Offre Duo'),
                TextColumn::make('duo_offer_percent')
                    ->label('Remise Duo')
                    ->state(fn (Product $record): string => $record->duo_offer_enabled ? ('-' . (int) $record->duo_offer_percent . '% (' . $record->duo_offer_min_qty . '+)') : '—')
                    ->badge()
                    ->color(fn (Product $record): string => $record->duo_offer_enabled ? 'warning' : 'gray'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
