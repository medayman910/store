<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\OrderAntiFakeService;
use App\Services\OrderLifecycleService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
        $count = Order::whereNull('archived_at')
            ->whereIn('commercial_status', ['new', 'confirmation_pending'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informations & Cycle de Vie')
                ->columns(3)
                ->schema([
                    TextInput::make('reference')
                        ->label('Référence')
                        ->placeholder('Générée automatiquement')
                        ->disabledOn('edit'),
                    Select::make('order_type')
                        ->label('Canal')
                        ->options(Order::ORDER_TYPES)
                        ->default('whatsapp')
                        ->required(),
                    Select::make('commercial_status')
                        ->label('Statut commercial')
                        ->options(Order::COMMERCIAL_STATUSES)
                        ->default('new')
                        ->required(),
                    Select::make('fulfillment_status')
                        ->label('Statut atelier')
                        ->options(Order::FULFILLMENT_STATUSES)
                        ->default('stock_allocation'),
                    Select::make('logistics_status')
                        ->label('Statut logistique')
                        ->options(Order::LOGISTICS_STATUSES)
                        ->default('not_shipped'),
                    Select::make('financial_status')
                        ->label('Statut financier COD')
                        ->options(Order::FINANCIAL_STATUSES)
                        ->default('unpaid'),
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
                    TextInput::make('carrier_name')->label('Transporteur')->placeholder('Amana, Cathedis, Ozons...'),
                    TextInput::make('tracking_number')->label('N° de suivi'),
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
                        ->addActionLabel('Ajouter un produit')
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
                ImageColumn::make('thumb')
                    ->label('')
                    ->state(fn (Order $record) => $record->primary_thumbnail_url)
                    ->square()
                    ->imageSize(40),

                TextColumn::make('reference')
                    ->label('Commande')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Order $record) => $record->created_at?->format('d/m H:i') . ' · ' . ($record->order_type_label)),

                TextColumn::make('customer_name')
                    ->label('Client')
                    ->searchable(['customer_name', 'customer_phone', 'city'])
                    ->weight('medium')
                    ->description(fn (Order $record) => "{$record->customer_phone} · {$record->city}"),

                TextColumn::make('items_summary')
                    ->label('Articles')
                    ->state(fn (Order $record) => $record->items_summary ?: '—')
                    ->limit(36)
                    ->wrap(),

                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', ' ') . ' MAD')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('commercial_status')
                    ->label('Commercial')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Order::COMMERCIAL_STATUSES[$state ?? 'new'] ?? $state)
                    ->color(fn (?string $state) => match ($state) {
                        'confirmed', 'completed' => 'success',
                        'confirmation_pending', 'new' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('logistics_status')
                    ->label('Logistique')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Order::LOGISTICS_STATUSES[$state ?? 'not_shipped'] ?? $state)
                    ->color(fn (?string $state) => match ($state) {
                        'delivered' => 'success',
                        'shipped', 'in_transit', 'out_for_delivery', 'pickup_pending' => 'info',
                        'refused', 'failed', 'returned' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('risk_level')
                    ->label('Fiabilité')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, Order $record): string => match ($state) {
                        'high' => "🚨 Risque ({$record->risk_score})",
                        'medium' => "⚠️ À vérifier ({$record->risk_score})",
                        default => '✓ Fiable',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'high' => 'danger',
                        'medium' => 'warning',
                        default => 'success',
                    })
                    ->tooltip(fn (Order $record): ?string => ! empty($record->risk_flags) ? implode(' · ', (array) $record->risk_flags) : null),

                TextColumn::make('financial_status')
                    ->label('Finance')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn (?string $state) => Order::FINANCIAL_STATUSES[$state ?? 'unpaid'] ?? $state)
                    ->color(fn (?string $state) => match ($state) {
                        'settled' => 'success',
                        'cod_collected', 'settlement_pending' => 'warning',
                        'refunded' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('commercial_status')->label('Commercial')->options(Order::COMMERCIAL_STATUSES),
                SelectFilter::make('fulfillment_status')->label('Atelier')->options(Order::FULFILLMENT_STATUSES),
                SelectFilter::make('logistics_status')->label('Logistique')->options(Order::LOGISTICS_STATUSES),
                SelectFilter::make('financial_status')->label('Finance COD')->options(Order::FINANCIAL_STATUSES),
                SelectFilter::make('order_type')->label('Canal')->options(Order::ORDER_TYPES),
                SelectFilter::make('risk_level')->label('Fiabilité / Risque')->options(Order::RISK_LEVELS),
                Filter::make('created_range')
                    ->label('Période')
                    ->form([
                        DatePicker::make('from')->label('Du'),
                        DatePicker::make('until')->label('Au'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('Gérer'),
                Action::make('quick_confirm')
                    ->label('Confirmer')
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->visible(fn (Order $record) => in_array($record->commercial_status, ['new', 'confirmation_pending'], true))
                    ->action(function (Order $record, OrderLifecycleService $service): void {
                        $service->transition($record, 'commercial', 'confirmed', 'Confirmation rapide liste');
                        Notification::make()->title("Commande {$record->reference} confirmée")->success()->send();
                    }),
                Action::make('print_invoice')
                    ->label('Facture')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Order $record): string => route('admin.print.order', ['order' => $record->id, 'type' => 'invoice']))
                    ->openUrlInNewTab(),
                Action::make('whatsapp')
                    ->label('WA')
                    ->color('gray')
                    ->url(fn (Order $record): string => $record->whatsapp_confirm_url)
                    ->openUrlInNewTab(),
                Action::make('archive_order')
                    ->label('Annuler')
                    ->color('danger')
                    ->icon('heroicon-o-archive-box')
                    ->visible(fn (Order $record) => is_null($record->archived_at))
                    ->form([
                        Select::make('reason')
                            ->label('Motif d’annulation / archivage')
                            ->options(Order::CANCELLATION_REASONS)
                            ->required(),
                    ])
                    ->action(function (Order $record, array $data, OrderLifecycleService $service): void {
                        $service->cancelAndArchive($record, $data['reason'], true);
                        Notification::make()->title("Commande {$record->reference} archivée")->warning()->send();
                    }),
                Action::make('blacklist_client')
                    ->label('Blacklister')
                    ->color('danger')
                    ->icon('heroicon-o-no-symbol')
                    ->requiresConfirmation()
                    ->modalHeading('Bloquer ce client (Liste Noire Anti-Fake)')
                    ->form([
                        TextInput::make('reason')
                            ->label('Motif du blocage')
                            ->default('Fausse commande / Retours répétés')
                            ->required(),
                        \Filament\Forms\Components\Toggle::make('also_cancel')
                            ->label('Annuler et archiver aussi cette commande (restaurer le stock)')
                            ->default(true),
                    ])
                    ->action(function (Order $record, array $data, OrderAntiFakeService $antiFake, OrderLifecycleService $lifecycle): void {
                        $antiFake->blacklistPhone((string) $record->customer_phone, $data['reason'], $record->source_ip);
                        if (! empty($data['also_cancel']) && is_null($record->archived_at)) {
                            $lifecycle->cancelAndArchive($record, 'Client blacklisté : ' . $data['reason'], true);
                        }
                        Notification::make()
                            ->title("Numéro {$record->customer_phone} ajouté à la Liste Noire")
                            ->danger()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_confirm')
                        ->label('Confirmer la sélection')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (Collection $records, OrderLifecycleService $service): void {
                            $records->each(fn (Order $o) => $service->transition($o, 'commercial', 'confirmed', 'Confirmation en masse'));
                            Notification::make()->title($records->count() . ' commande(s) confirmée(s)')->success()->send();
                        }),
                    BulkAction::make('bulk_ready')
                        ->label('Marquer Prêtes à expédier')
                        ->icon('heroicon-o-cube')
                        ->action(function (Collection $records, OrderLifecycleService $service): void {
                            $records->each(fn (Order $o) => $service->transition($o, 'fulfillment', 'ready_for_shipment', 'Préparation groupée'));
                            Notification::make()->title($records->count() . ' commande(s) prête(s)')->success()->send();
                        }),
                    BulkAction::make('bulk_print_labels')
                        ->label('Imprimer Étiquettes (100×150 mm)')
                        ->icon('heroicon-o-printer')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');
                            return redirect()->to(route('admin.print.bulk', ['ids' => $ids, 'type' => 'shipping_label']));
                        }),
                    BulkAction::make('bulk_print_invoices')
                        ->label('Imprimer Factures (A4)')
                        ->icon('heroicon-o-document-text')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');
                            return redirect()->to(route('admin.print.bulk', ['ids' => $ids, 'type' => 'invoice']));
                        }),
                    BulkAction::make('bulk_print_manifest')
                        ->label('Imprimer Manifeste groupé (A4)')
                        ->icon('heroicon-o-clipboard-document-list')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');
                            return redirect()->to(route('admin.print.bulk', ['ids' => $ids, 'type' => 'manifest']));
                        }),
                    BulkAction::make('bulk_archive')
                        ->label('Annuler & Archiver')
                        ->icon('heroicon-o-archive-box')
                        ->color('danger')
                        ->form([
                            Select::make('reason')
                                ->label('Motif')
                                ->options(Order::CANCELLATION_REASONS)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data, OrderLifecycleService $service): void {
                            $records->each(fn (Order $o) => $service->cancelAndArchive($o, $data['reason'], true));
                            Notification::make()->title($records->count() . ' commande(s) archivée(s)')->warning()->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'view' => ViewOrder::route('/{record}'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
