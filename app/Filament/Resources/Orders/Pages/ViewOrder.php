<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderLifecycleService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected string $view = 'filament.orders.view-order';

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->load(['items.product', 'items.variant.color', 'customer.orders', 'statusLogs.user']);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirm_order')
                ->label('Confirmer COD')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn () => in_array($this->record->commercial_status, ['new', 'confirmation_pending'], true))
                ->action(function (OrderLifecycleService $service): void {
                    $service->transition($this->record, 'commercial', 'confirmed', 'Confirmée depuis la fiche commande');
                    $this->refreshRecord();
                    Notification::make()->title('Commande confirmée')->success()->send();
                }),

            Action::make('update_lifecycle')
                ->label('Changer statut')
                ->color('primary')
                ->icon('heroicon-o-arrow-path')
                ->form([
                    Select::make('pillar')
                        ->label('Flux / Pilier')
                        ->options([
                            'commercial' => 'Commercial',
                            'fulfillment' => 'Atelier & Préparation',
                            'logistics' => 'Logistique & Livraison',
                            'financial' => 'Finance & COD',
                        ])
                        ->required()
                        ->reactive(),
                    Select::make('to_status')
                        ->label('Nouveau statut')
                        ->options(fn (callable $get) => match ($get('pillar')) {
                            'commercial' => Order::COMMERCIAL_STATUSES,
                            'fulfillment' => Order::FULFILLMENT_STATUSES,
                            'logistics' => Order::LOGISTICS_STATUSES,
                            'financial' => Order::FINANCIAL_STATUSES,
                            default => [],
                        })
                        ->required(),
                    Textarea::make('reason')
                        ->label('Motif / Note (journal d’audit)')
                        ->rows(2),
                ])
                ->action(function (array $data, OrderLifecycleService $service): void {
                    $service->transition($this->record, $data['pillar'], $data['to_status'], $data['reason'] ?? null);
                    $this->refreshRecord();
                    Notification::make()->title('Statut mis à jour & tracé')->success()->send();
                }),

            Action::make('shipping_info')
                ->label('Expédition & Suivi')
                ->color('info')
                ->icon('heroicon-o-truck')
                ->form([
                    TextInput::make('carrier_name')
                        ->label('Transporteur')
                        ->default(fn () => $this->record->carrier_name)
                        ->placeholder('Ex : Amana, Cathedis, Ozons, Livreur interne'),
                    TextInput::make('tracking_number')
                        ->label('Numéro de suivi')
                        ->default(fn () => $this->record->tracking_number),
                    Select::make('logistics_status')
                        ->label('Statut logistique')
                        ->options(Order::LOGISTICS_STATUSES)
                        ->default(fn () => $this->record->logistics_status)
                        ->required(),
                ])
                ->action(function (array $data, OrderLifecycleService $service): void {
                    $this->record->update([
                        'carrier_name' => $data['carrier_name'] ?: null,
                        'tracking_number' => $data['tracking_number'] ?: null,
                    ]);
                    $service->transition($this->record, 'logistics', $data['logistics_status'], 'Mise à jour expédition : ' . ($data['carrier_name'] ?: 'Atelier') . ($data['tracking_number'] ? ' #' . $data['tracking_number'] : ''));
                    $this->refreshRecord();
                    Notification::make()->title('Informations d’expédition enregistrées')->success()->send();
                }),

            Action::make('cancel_archive')
                ->label('Annuler / Archiver')
                ->color('danger')
                ->icon('heroicon-o-archive-box')
                ->visible(fn () => is_null($this->record->archived_at))
                ->form([
                    Select::make('reason')
                        ->label('Motif d’annulation')
                        ->options(Order::CANCELLATION_REASONS)
                        ->required(),
                ])
                ->action(function (array $data, OrderLifecycleService $service): void {
                    $service->cancelAndArchive($this->record, $data['reason'], true);
                    $this->refreshRecord();
                    Notification::make()->title('Commande annulée et archivée')->warning()->send();
                }),

            EditAction::make()->label('Modifier'),
        ];
    }

    public function quickTransition(string $pillar, string $toStatus, ?string $reason = null): void
    {
        app(OrderLifecycleService::class)->transition($this->record, $pillar, $toStatus, $reason);
        $this->refreshRecord();
        Notification::make()->title('Transition enregistrée')->success()->send();
    }

    public function logAttempt(string $outcome): void
    {
        $callback = $outcome === 'pas_de_reponse' ? now()->addHours(2) : null;
        app(OrderLifecycleService::class)->logConfirmationAttempt($this->record, $outcome, 'Action rapide fiche commande', $callback);
        $this->refreshRecord();
        Notification::make()->title('Tentative enregistrée')->info()->send();
    }

    protected function refreshRecord(): void
    {
        $this->record = $this->record->fresh(['items.product', 'items.variant.color', 'customer.orders', 'statusLogs.user']);
    }

    public function getDuplicateCount(): int
    {
        return Order::where('customer_phone', $this->record->customer_phone)
            ->where('id', '!=', $this->record->id)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();
    }
}
