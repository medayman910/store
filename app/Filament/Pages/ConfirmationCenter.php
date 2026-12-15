<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Services\OrderLifecycleService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class ConfirmationCenter extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoneArrowUpRight;

    protected static ?string $navigationLabel = 'Centre de Confirmation COD';

    protected static ?string $title = 'Centre de Confirmation COD';

    protected static string|UnitEnum|null $navigationGroup = 'Commerce & COD';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.confirmation-center';

    public string $search = '';

    public array $cancelReasons = [];

    public static function getNavigationBadge(): ?string
    {
        $count = Order::whereNull('archived_at')
            ->whereIn('commercial_status', ['new', 'confirmation_pending'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public function getQueue(): Collection
    {
        return Order::query()
            ->with(['items.product', 'customer.orders'])
            ->whereNull('archived_at')
            ->whereIn('commercial_status', ['new', 'confirmation_pending'])
            ->when(filled($this->search), function ($q) {
                $s = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('reference', 'like', $s)
                        ->orWhere('customer_name', 'like', $s)
                        ->orWhere('customer_phone', 'like', $s)
                        ->orWhere('city', 'like', $s);
                });
            })
            ->orderByRaw('CASE WHEN callback_at IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('created_at', 'asc')
            ->limit(40)
            ->get();
    }

    public function confirmOrder(int $orderId): void
    {
        $order = Order::findOrFail($orderId);
        app(OrderLifecycleService::class)->transition($order, 'commercial', 'confirmed', 'Confirmée depuis le Centre de Confirmation COD');

        Notification::make()
            ->title("Commande {$order->reference} confirmée")
            ->body('Transférée automatiquement vers la file Atelier / Préparation.')
            ->success()
            ->send();
    }

    public function logNoAnswer(int $orderId): void
    {
        $order = Order::findOrFail($orderId);
        app(OrderLifecycleService::class)->logConfirmationAttempt(
            $order,
            'pas_de_reponse',
            'Client injoignable — rappel programmé',
            now()->addHours(2)
        );

        Notification::make()
            ->title("Tentative enregistrée ({$order->reference})")
            ->body('Rappel programmé dans 2 heures.')
            ->info()
            ->send();
    }

    public function cancelOrder(int $orderId): void
    {
        $order = Order::findOrFail($orderId);
        $reason = $this->cancelReasons[$orderId] ?? 'Injoignable après plusieurs tentatives';
        app(OrderLifecycleService::class)->cancelAndArchive($order, $reason, true);

        Notification::make()
            ->title("Commande {$order->reference} annulée & archivée")
            ->body("Motif : {$reason}")
            ->warning()
            ->send();
    }

    public function blacklistOrder(int $orderId): void
    {
        $order = Order::findOrFail($orderId);
        $reason = $this->cancelReasons[$orderId] ?? 'Fausse commande / Client à risque';

        app(\App\Services\OrderAntiFakeService::class)->blacklistPhone(
            (string) $order->customer_phone,
            $reason,
            $order->source_ip
        );
        app(OrderLifecycleService::class)->cancelAndArchive($order, 'Blacklisté : ' . $reason, true);

        Notification::make()
            ->title("Client bloqué ({$order->customer_phone})")
            ->body("Ajouté à la Liste Noire Anti-Fake et commande {$order->reference} annulée (stock restauré).")
            ->danger()
            ->send();
    }
}
