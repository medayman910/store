<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $navigationLabel = 'Avis clients vérifiés';

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique & Pixels';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $pending = Review::where('is_approved', false)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')->relationship('product', 'name_fr')->label('Produit')->required(),
            TextInput::make('customer_name')->label('Nom cliente')->required(),
            TextInput::make('city')->label('Ville'),
            TextInput::make('rating')->label('Note (1–5)')->numeric()->minValue(1)->maxValue(5)->default(5)->required(),
            Textarea::make('comment')->label('Témoignage authentique')->required()->columnSpanFull(),
            Toggle::make('is_verified')->label('Achat vérifié')->default(false),
            Toggle::make('is_approved')->label('Publier sur la boutique')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('customer_name')->label('Cliente')->weight('bold')->searchable(),
                TextColumn::make('city')->label('Ville')->toggleable(),
                TextColumn::make('product.name_fr')->label('Produit')->searchable(),
                TextColumn::make('rating')->label('Note')->suffix(' / 5')->badge()->color('warning'),
                TextColumn::make('comment')->label('Avis')->limit(45)->wrap(),
                IconColumn::make('is_verified')->label('Vérifié')->boolean(),
                IconColumn::make('is_approved')->label('Publié')->boolean(),
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_approved')
                    ->label('Statut de publication')
                    ->trueLabel('Publiés uniquement')
                    ->falseLabel('En attente de validation'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approuver')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Review $record): bool => ! $record->is_approved)
                    ->action(function (Review $record): void {
                        $record->update(['is_approved' => true]);
                        Notification::make()->title('Avis approuvé et publié sur la boutique')->success()->send();
                    }),
                Action::make('unpublish')
                    ->label('Masquer')
                    ->icon('heroicon-o-eye-slash')
                    ->color('gray')
                    ->visible(fn (Review $record): bool => (bool) $record->is_approved)
                    ->action(function (Review $record): void {
                        $record->update(['is_approved' => false]);
                        Notification::make()->title('Avis masqué de la boutique')->warning()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}
