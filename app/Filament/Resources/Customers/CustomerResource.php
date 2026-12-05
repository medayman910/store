<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Models\Customer;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Commerce & COD';

    protected static ?string $navigationLabel = 'Clients & Historique';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profil client')
                ->columns(2)
                ->schema([
                    TextInput::make('full_name')->label('Nom complet')->required(),
                    TextInput::make('phone')->label('Téléphone')->required(),
                    TextInput::make('city')->label('Ville'),
                    TextInput::make('orders_count')->label('Total commandes')->disabled(),
                    TextInput::make('total_spent')->label('Total dépensé (MAD)')->disabled(),
                    Textarea::make('address')->label('Adresse principale')->columnSpanFull(),
                    Textarea::make('notes')->label('Notes internes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')->label('Client')->searchable()->weight('bold'),
                TextColumn::make('phone')->label('Téléphone')->searchable(),
                TextColumn::make('city')->label('Ville')->searchable(),
                TextColumn::make('orders_count')->label('Commandes')->badge()->color('primary')->sortable(),
                TextColumn::make('total_spent')->label('Total dépensé')->suffix(' MAD')->sortable()->weight('bold'),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y'),
            ])
            ->recordActions([
                EditAction::make()->label('Fiche & Historique'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
