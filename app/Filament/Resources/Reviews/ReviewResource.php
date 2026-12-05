<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $navigationLabel = 'Avis clients vérifiés';

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique & Pixels';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')->relationship('product', 'name_fr')->label('Produit'),
            TextInput::make('customer_name')->label('Nom cliente')->required(),
            TextInput::make('city')->label('Ville'),
            TextInput::make('rating')->label('Note (1–5)')->numeric()->minValue(1)->maxValue(5)->default(5),
            Textarea::make('comment')->label('Témoignage authentique')->required()->columnSpanFull(),
            Toggle::make('is_verified')->label('Achat vérifié')->default(true),
            Toggle::make('is_approved')->label('Publier sur la boutique')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer_name')->label('Cliente')->weight('bold'),
                TextColumn::make('product.name_fr')->label('Produit'),
                TextColumn::make('rating')->label('Note')->suffix(' / 5'),
                IconColumn::make('is_approved')->label('Publié')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}
