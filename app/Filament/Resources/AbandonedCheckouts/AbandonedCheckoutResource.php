<?php

namespace App\Filament\Resources\AbandonedCheckouts;

use App\Filament\Resources\AbandonedCheckouts\Pages\ManageAbandonedCheckouts;
use App\Models\AbandonedCheckout;
use App\Models\AutomationLog;
use App\Services\WhatsAppCloudService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AbandonedCheckoutResource extends Resource
{
    protected static ?string $model = AbandonedCheckout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $navigationLabel = 'Paniers abandonnés';

    protected static ?string $modelLabel = 'Panier abandonné';

    protected static ?string $pluralModelLabel = 'Paniers abandonnés';

    protected static string|UnitEnum|null $navigationGroup = 'Commerce & COD';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = AbandonedCheckout::where('status', 'abandoned')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('customer_name')->label('Nom du client'),
            TextInput::make('customer_phone')->label('Téléphone')->required(),
            TextInput::make('city')->label('Ville'),
            TextInput::make('address')->label('Adresse'),
            Select::make('status')
                ->label('Statut')
                ->options(AbandonedCheckout::STATUSES)
                ->required(),
            TextInput::make('primary_item_summary')
                ->label('Sélection')
                ->disabled(),
            Textarea::make('recovery_notes')
                ->label('Notes de relance')
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_activity_at', 'desc')
            ->columns([
                TextColumn::make('last_activity_at')
                    ->label('Activité')
                    ->since()
                    ->description(fn (AbandonedCheckout $r) => $r->last_activity_at?->format('d/m H:i'))
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Client')
                    ->placeholder('Visiteur sans nom')
                    ->description(fn (AbandonedCheckout $r) => $r->city ?: 'Ville non renseignée')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('customer_phone')
                    ->label('Téléphone')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('primary_item_summary')
                    ->label('Modèle visé')
                    ->placeholder('Panier ADRIN')
                    ->limit(36)
                    ->wrap(),
                TextColumn::make('estimated_total')
                    ->label('Valeur')
                    ->money('MAD')
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => AbandonedCheckout::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'abandoned' => 'warning',
                        'contacted' => 'info',
                        'recovered' => 'success',
                        'lost' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('reminder_count')
                    ->label('Relances')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'info' : 'gray')
                    ->formatStateUsing(fn (int $state, AbandonedCheckout $r) => $state > 0
                        ? "{$state}× (" . ($r->reminded_at?->diffForHumans() ?? 'envoyé') . ')'
                        : 'Aucune'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options(AbandonedCheckout::STATUSES),
            ])
            ->recordActions([
                Action::make('whatsapp_chat')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->url(fn (AbandonedCheckout $record): string => $record->buildWhatsAppRecoveryUrl(), shouldOpenInNewTab: true)
                    ->visible(fn (AbandonedCheckout $record): bool => $record->status !== 'recovered'),

                Action::make('whatsapp_api_remind')
                    ->label('Relancer API')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Envoyer une relance WhatsApp Cloud API ?')
                    ->modalDescription(fn (AbandonedCheckout $record) => "Message envoyé à {$record->customer_phone} pour {$record->primary_item_summary}.")
                    ->visible(fn (AbandonedCheckout $record): bool => $record->status !== 'recovered' && app(WhatsAppCloudService::class)->isConfigured())
                    ->action(function (AbandonedCheckout $record): void {
                        $wa = app(WhatsAppCloudService::class);
                        $res = $wa->sendText($record->customer_phone, $record->buildWhatsAppRecoveryText());
                        if ($res['ok'] ?? false) {
                            $record->update([
                                'status' => 'contacted',
                                'reminded_at' => now(),
                                'reminder_count' => $record->reminder_count + 1,
                            ]);
                            AutomationLog::record(
                                rule: 'abandoned_manual_wa',
                                channel: 'whatsapp',
                                status: 'sent',
                                message: "Relance panier abandonné envoyée à {$record->customer_phone}.",
                                recipient: $record->normalized_phone
                            );
                            Notification::make()->title('Relance WhatsApp envoyée !')->success()->send();
                        } else {
                            Notification::make()
                                ->title('Échec envoi WhatsApp API')
                                ->body($res['message'] ?? 'Utilisez le bouton WhatsApp (wa.me).')
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('convert_order')
                    ->label('Convertir')
                    ->icon('heroicon-o-check-circle')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Convertir ce panier en commande COD ?')
                    ->modalDescription(fn (AbandonedCheckout $record) => "Créera une commande réelle pour {$record->customer_name} ({$record->customer_phone}) — {$record->primary_item_summary}.")
                    ->visible(fn (AbandonedCheckout $record): bool => $record->status !== 'recovered')
                    ->action(function (AbandonedCheckout $record): void {
                        $order = $record->convertToOrder();
                        Notification::make()
                            ->title("Commande {$order->reference} créée !")
                            ->body('Le panier abandonné a été marqué comme récupéré.')
                            ->success()
                            ->send();
                    }),

                Action::make('mark_contacted')
                    ->label('Contacté')
                    ->icon('heroicon-o-phone-arrow-up-right')
                    ->color('gray')
                    ->visible(fn (AbandonedCheckout $record): bool => $record->status === 'abandoned')
                    ->action(fn (AbandonedCheckout $record) => $record->update([
                        'status' => 'contacted',
                        'reminded_at' => now(),
                        'reminder_count' => max(1, $record->reminder_count + 1),
                    ])),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAbandonedCheckouts::route('/'),
        ];
    }
}
