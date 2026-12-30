<?php

namespace App\Filament\Resources\ProductBundles;

use App\Filament\Resources\ProductBundles\Pages\ManageProductBundles;
use App\Models\Product;
use App\Models\ProductBundle;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ProductBundleResource extends Resource
{
    protected static ?string $model = ProductBundle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static ?string $navigationLabel = 'Packs & Offres Duo';

    protected static ?string $modelLabel = 'Pack / Offre Duo';

    protected static ?string $pluralModelLabel = 'Packs & Offres Duo';

    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue & Stock';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_fr')
                ->label('Nom du Pack')
                ->placeholder('Ex : Duo Business & Sport')
                ->required()
                ->maxLength(120),
            TextInput::make('badge_fr')
                ->label('Étiquette courte (optionnel)')
                ->placeholder('Ex : PACK DUO ou OFFRE EXCLUSIVE')
                ->maxLength(40),
            Select::make('products')
                ->label('Produits inclus dans le Pack (2 ou 3 sacs)')
                ->relationship('products', 'name_fr')
                ->multiple()
                ->preload()
                ->searchable()
                ->minItems(2)
                ->maxItems(3)
                ->required()
                ->live()
                ->helperText('Sélectionnez 2 ou 3 produits à vendre ensemble au prix du pack.')
                ->columnSpanFull(),
            TextInput::make('bundle_price')
                ->label('Prix final du Pack (MAD)')
                ->numeric()
                ->minValue(1)
                ->suffix('MAD')
                ->required()
                ->live()
                ->helperText(function ($get): string {
                    $ids = array_filter((array) $get('products'));
                    if (count($ids) < 2) {
                        return 'Sélectionnez au moins 2 produits pour voir le total normal et l’économie calculée.';
                    }
                    $regular = (float) Product::whereIn('id', $ids)->sum('price');
                    $bundlePrice = (float) ($get('bundle_price') ?: 0);
                    $regFmt = number_format($regular, 0, ',', ' ') . ' MAD';
                    if ($bundlePrice <= 0) {
                        return "Prix normal cumulé : {$regFmt}. Saisissez le prix final souhaité pour le pack.";
                    }
                    $saving = max(0, $regular - $bundlePrice);
                    $pct = $regular > 0 ? (int) round(($saving / $regular) * 100) : 0;
                    $savFmt = number_format($saving, 0, ',', ' ') . ' MAD';

                    return $saving > 0
                        ? "Prix normal : {$regFmt} → Économie client : −{$savFmt} (−{$pct}%)"
                        : "Attention : le prix normal cumulé est de {$regFmt} (aucune économie affichée).";
                }),
            TextInput::make('sort_order')
                ->label('Ordre d’affichage')
                ->numeric()
                ->default(0),
            Select::make('targetProducts')
                ->label('Afficher sur les pages produits (optionnel)')
                ->relationship('targetProducts', 'name_fr')
                ->multiple()
                ->preload()
                ->searchable()
                ->helperText('Laissez vide pour afficher ce pack automatiquement sur les pages de tous les produits inclus dans le pack.')
                ->columnSpanFull(),
            TextInput::make('subtitle_fr')
                ->label('Phrase courte (optionnel)')
                ->placeholder('Ex : Associez vos deux essentiels au tarif privilège.')
                ->maxLength(160)
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label('Actif sur la boutique')
                ->default(true)
                ->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->with(['products', 'targetProducts']))
            ->columns([
                TextColumn::make('name_fr')
                    ->label('Pack')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (ProductBundle $record): string => $record->products->pluck('name_fr')->implode(' + ')),
                TextColumn::make('regular_total')
                    ->label('Prix normal')
                    ->state(fn (ProductBundle $record): string => number_format($record->regular_total, 0, ',', ' ') . ' MAD')
                    ->color('gray'),
                TextColumn::make('bundle_price')
                    ->label('Prix du Pack')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 0, ',', ' ') . ' MAD')
                    ->weight('bold'),
                TextColumn::make('savings')
                    ->label('Économie')
                    ->badge()
                    ->color('success')
                    ->state(fn (ProductBundle $record): string => $record->savings_amount > 0
                        ? '−' . number_format($record->savings_amount, 0, ',', ' ') . ' MAD (−' . $record->savings_percent . '%)'
                        : '0 MAD'),
                TextColumn::make('targets')
                    ->label('Pages cibles')
                    ->state(fn (ProductBundle $record): string => $record->targetProducts->isEmpty()
                        ? 'Auto (' . $record->products->count() . ' fiches)'
                        : $record->targetProducts->count() . ' fiche(s) ciblée(s)')
                    ->badge()
                    ->color('gray'),
                ToggleColumn::make('is_active')->label('Actif'),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(fn () => app(\App\Services\StoreCacheService::class)->clearStorefrontData()),
                DeleteAction::make()
                    ->after(fn () => app(\App\Services\StoreCacheService::class)->clearStorefrontData()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProductBundles::route('/')];
    }
}
