<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Models\Order;
use App\Models\ProductVariant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Commerce & COD';

    protected static ?string $navigationLabel = 'Commandes COD';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = Order::whereIn('status', ['nouvelle', 'a_confirmer'])->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informations de commande')
                ->columns(3)
                ->schema([
                    TextInput::make('reference')
                        ->label('Référence')
                        ->placeholder('Générée automatiquement')
                        ->disabledOn('edit'),
                    Select::make('order_type')
                        ->label('Type / Canal de commande')
                        ->options(Order::ORDER_TYPES)
                        ->default('whatsapp')
                        ->required(),
                    Select::make('status')
                        ->label('Statut COD')
                        ->options(Order::STATUSES)
                        ->default('nouvelle')
                        ->required(),
                ]),

            Section::make('Client & Livraison')
                ->columns(2)
                ->schema([
                    Select::make('customer_id')
                        ->relationship('customer', 'full_name')
                        ->label('Client existant (optionnel)')
                        ->searchable()
                        ->preload(),
                    TextInput::make('customer_name')->label('Nom complet')->required(),
                    TextInput::make('customer_phone')->label('Téléphone')->required(),
                    TextInput::make('city')->label('Ville')->required(),
                    Textarea::make('address')->label('Adresse de livraison')->required()->columnSpanFull(),
                    Textarea::make('notes')->label('Notes')->columnSpanFull(),
                ]),

            Section::make('Produits & Variantes commandés')
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->columns(3)
                        ->schema([
                            Select::make('product_variant_id')
                                ->label('Produit · Teinte · SKU')
                                ->options(function () {
                                    return ProductVariant::with(['product', 'color'])
                                        ->get()
                                        ->mapWithKeys(fn (ProductVariant $v) => [
                                            $v->id => "{$v->product?->name_fr} — {$v->color?->name_fr} ({$v->sku}) · " . number_format($v->effective_price, 0, ',', ' ') . ' MAD',
                                        ]);
                                })
                                ->searchable()
                                ->required()
                                ->reactive()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    $v = ProductVariant::with('product')->find($state);
                                    if ($v) {
                                        $set('unit_price', $v->effective_price);
                                    }
                                }),
                            TextInput::make('quantity')
                                ->label('Quantité')
                                ->numeric()
                                ->minValue(1)
                                ->default(1)
                                ->required(),
                            TextInput::make('unit_price')
                                ->label('Prix unitaire (MAD)')
                                ->numeric()
                                ->required(),
                        ])
                        ->addActionLabel('Ajouter un produit à la commande')
                        ->minItems(1),
                ]),

            Section::make('Totaux & Livraison')
                ->columns(3)
                ->schema([
                    TextInput::make('shipping_fee')->label('Frais livraison (MAD)')->numeric()->default(35),
                    TextInput::make('discount_amount')->label('Remise (MAD)')->numeric()->default(0),
                    TextInput::make('total')->label('Total COD (MAD)')->numeric()->disabled()->dehydrated(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['items.product', 'customer']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Réf')->searchable()->weight('bold')->copyable(),
                TextColumn::make('order_type')
                    ->label('Canal')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Order::ORDER_TYPES[$state ?? 'web_cod'] ?? $state)
                    ->color(fn (?string $state) => match ($state) {
                        'whatsapp' => 'success',
                        'instagram' => 'warning',
                        'atelier' => 'primary',
                        default => 'info',
                    }),
                TextColumn::make('items_summary')
                    ->label('Produits commandés')
                    ->state(fn (Order $record) => $record->items_summary ?: '—')
                    ->wrap()
                    ->limit(55),
                TextColumn::make('customer_name')->label('Client')->searchable(),
                TextColumn::make('customer_phone')->label('Téléphone')->searchable(),
                TextColumn::make('city')->label('Ville')->searchable(),
                TextColumn::make('total')->label('Total')->suffix(' MAD')->sortable()->weight('bold'),
                SelectColumn::make('status')->label('Statut')->options(Order::STATUSES),
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(Order::STATUSES),
                SelectFilter::make('order_type')->label('Canal de commande')->options(Order::ORDER_TYPES),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->color('success')
                    ->url(function (Order $record): string {
                        $phone = preg_replace('/[^0-9]/', '', $record->customer_phone);
                        if (str_starts_with($phone, '0')) {
                            $phone = '212' . substr($phone, 1);
                        }
                        $msg = "Bonjour {$record->customer_name}, nous confirmons votre commande ADRIN {$record->reference} ({$record->items_summary} · {$record->total} MAD à la livraison à {$record->city}).";
                        return "https://wa.me/{$phone}?text=" . urlencode($msg);
                    })
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOrders::route('/'),
        ];
    }
}
