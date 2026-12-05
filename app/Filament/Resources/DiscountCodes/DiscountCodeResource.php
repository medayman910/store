<?php

namespace App\Filament\Resources\DiscountCodes;

use App\Filament\Resources\DiscountCodes\Pages\ManageDiscountCodes;
use App\Models\DiscountCode;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DiscountCodeResource extends Resource
{
    protected static ?string $model = DiscountCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $navigationLabel = 'Codes Promo';

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique & Pixels';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Code')->required()->unique(ignoreRecord: true),
            Select::make('type')->label('Type')->options(['percent' => 'Pourcentage (%)', 'fixed' => 'Montant fixe (MAD)'])->default('percent')->required(),
            TextInput::make('value')->label('Valeur')->numeric()->required(),
            TextInput::make('min_order_amount')->label('Minimum panier (MAD)')->numeric(),
            TextInput::make('max_uses')->label('Limite d’utilisations')->numeric(),
            DateTimePicker::make('expires_at')->label('Date d’expiration'),
            Toggle::make('is_active')->label('Actif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Code')->weight('bold')->searchable(),
                TextColumn::make('type')->label('Type'),
                TextColumn::make('value')->label('Valeur'),
                TextColumn::make('uses_count')->label('Utilisations'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDiscountCodes::route('/')];
    }
}
