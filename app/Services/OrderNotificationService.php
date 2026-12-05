<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OrderNotificationService
{
    public function notifyNewOrder(Order $order): void
    {
        // 1. Real-time Filament Database Notification for Admin Users
        try {
            $admins = User::all();
            if ($admins->isNotEmpty() && class_exists(Notification::class)) {
                Notification::make()
                    ->title("Nouvelle commande {$order->reference}")
                    ->body("{$order->customer_name} ({$order->city}) · " . number_format((float) $order->total, 0, ',', ' ') . ' MAD')
                    ->success()
                    ->sendToDatabase($admins);
            }
        } catch (\Throwable $e) {
            Log::warning('Filament order notification skipped: ' . $e->getMessage());
        }

        // 2. Optional Telegram Bot Notification
        if (StoreSetting::getValue('telegram_enabled') === '1') {
            $token = trim((string) StoreSetting::getValue('telegram_bot_token'));
            $chatId = trim((string) StoreSetting::getValue('telegram_chat_id'));

            if ($token !== '' && $chatId !== '') {
                $itemsText = $order->items
                    ->map(fn ($i) => "• {$i->product_name} ({$i->color_name}) × {$i->quantity}")
                    ->implode("\n");

                $message = "🛍 *Nouvelle commande ADRIN*\n"
                    . "Réf : `{$order->reference}`\n"
                    . "Client : {$order->customer_name}\n"
                    . "Tél : {$order->customer_phone}\n"
                    . "Ville : {$order->city}\n"
                    . "Adresse : {$order->address}\n"
                    . "Articles :\n{$itemsText}\n"
                    . "Total COD : *" . number_format((float) $order->total, 0, ',', ' ') . " MAD*";

                try {
                    Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => $message,
                        'parse_mode' => 'Markdown',
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Telegram order notification failed: ' . $e->getMessage());
                }
            }
        }
    }
}
