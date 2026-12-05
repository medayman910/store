<?php

namespace App\Filament\Resources\ShippingZones;

use App\Filament\Resources\ShippingZones\Pages\ManageShippingZones;
use App\Models\ShippingZone;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShippingZoneResource extends Resource
{
    protected static ?string $model = ShippingZone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Livraison par ville';

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique & Pixels';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('city_name')->label('Ville / Zone')->required(),
            TextInput::make('fee')->label('Frais (MAD)')->numeric()->required()->default(35),
            TextInput::make('estimated_days')->label('Délai estimé')->default('24–72h'),
            Textarea::make('aliases')->label('Mots-clés / Variantes (séparés par virgule)')->helperText('Ex : casa, الدار البيضاء, bouskoura')->columnSpanFull(),
            Toggle::make('is_default')->label('Tarif par défaut (autres villes)'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('city_name')->label('Zone')->searchable()->weight('bold'),
                TextColumn::make('fee')->label('Tarif')->suffix(' MAD')->sortable(),
                TextColumn::make('estimated_days')->label('Délai'),
                IconColumn::make('is_default')->label('Par défaut')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageShippingZones::route('/')];
    }
}
