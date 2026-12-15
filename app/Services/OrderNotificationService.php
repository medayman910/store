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
    public const DEFAULT_WA_TEMPLATE_FR = "Bonjour {name}, merci pour votre commande ADRIN {ref} ({items} · {total} MAD à la livraison à {city}). Pouvez-vous confirmer votre adresse de livraison ?";

    public const DEFAULT_WA_TEMPLATE_AR = "مرحباً {name}، شكراً لطلبك من ADRIN ({ref} · {items} · المبلغ عند الاستلام: {total} درهم بمدينة {city}). هل يمكنكِ تأكيد عنوان التوصيل؟";

    public function buildWhatsappUrl(Order $order, string $lang = 'fr'): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $order->customer_phone);
        if (str_starts_with($phone, '0')) {
            $phone = '212' . substr($phone, 1);
        }

        $settingKey = $lang === 'ar' ? 'whatsapp_confirm_template_ar' : 'whatsapp_confirm_template_fr';
        $fallback = $lang === 'ar' ? self::DEFAULT_WA_TEMPLATE_AR : self::DEFAULT_WA_TEMPLATE_FR;
        $template = trim((string) StoreSetting::getValue($settingKey)) ?: $fallback;

        $msg = strtr($template, [
            '{name}' => $order->customer_name,
            '{ref}' => $order->reference,
            '{items}' => $order->items_summary ?: 'Création ADRIN',
            '{total}' => number_format((float) $order->total, 0, ',', ' '),
            '{city}' => $order->city,
            '{address}' => $order->address,
        ]);

        return "https://wa.me/{$phone}?text=" . urlencode($msg);
    }

    public function notifyNewOrder(Order $order): void
    {
        $order->loadMissing('items');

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

        // 2. Telegram Bot Notification with Inline WhatsApp & Order Action Buttons
        if (StoreSetting::getValue('telegram_enabled') === '1') {
            $token = trim((string) StoreSetting::getValue('telegram_bot_token'));
            $chatId = trim((string) StoreSetting::getValue('telegram_chat_id'));

            if ($token !== '' && $chatId !== '') {
                $itemsText = $order->items
                    ->map(fn ($i) => '• ' . e($i->product_name) . ($i->color_name ? ' (' . e($i->color_name) . ')' : '') . ' × ' . (int) $i->quantity)
                    ->implode("\n");

                $totalFmt = number_format((float) $order->total, 0, ',', ' ');
                $riskBanner = '';
                if ($order->risk_level === 'high') {
                    $flagsStr = implode(' · ', (array) ($order->risk_flags ?? []));
                    $riskBanner = "🚨 <b>ALERTE RISQUE ÉLEVÉ ({$order->risk_score}/100)</b>\n" . ($flagsStr ? "⚠️ " . e($flagsStr) . "\n" : '') . "━━━━━━━━━━━━━━━\n";
                } elseif ($order->risk_level === 'medium') {
                    $flagsStr = implode(' · ', (array) ($order->risk_flags ?? []));
                    $riskBanner = "⚠️ <b>À vérifier ({$order->risk_score}/100)</b>" . ($flagsStr ? ' · ' . e($flagsStr) : '') . "\n";
                }
                $message = $riskBanner
                    . "🛍 <b>Nouvelle commande ADRIN</b>\n"
                    . "━━━━━━━━━━━━━━━\n"
                    . "📌 <b>Réf :</b> <code>" . e($order->reference) . "</code>\n"
                    . "👤 <b>Client :</b> " . e($order->customer_name) . "\n"
                    . "📞 <b>Tél :</b> <code>" . e($order->customer_phone) . "</code>\n"
                    . "📍 <b>Ville :</b> " . e($order->city) . "\n"
                    . "🏠 <b>Adresse :</b> " . e($order->address) . "\n"
                    . "👜 <b>Articles :</b>\n{$itemsText}\n"
                    . "━━━━━━━━━━━━━━━\n"
                    . "💰 <b>Total COD : {$totalFmt} MAD</b>";

                $waFrUrl = $this->buildWhatsappUrl($order, 'fr');
                $waArUrl = $this->buildWhatsappUrl($order, 'ar');
                $orderAdminUrl = url("/admin/orders/{$order->id}");
                $invoiceUrl = url("/admin/print/order/{$order->id}/invoice");

                $keyboard = [
                    [
                        ['text' => '💬 WhatsApp (FR)', 'url' => $waFrUrl],
                        ['text' => '💬 واتساب (AR)', 'url' => $waArUrl],
                    ],
                ];

                // Telegram only allows public HTTPS/HTTP non-localhost URLs in inline buttons
                if (! str_contains($orderAdminUrl, '127.0.0.1') && ! str_contains($orderAdminUrl, 'localhost')) {
                    $keyboard[] = [
                        ['text' => '📦 Gérer commande', 'url' => $orderAdminUrl],
                        ['text' => '🖨️ Facture A4', 'url' => $invoiceUrl],
                    ];
                }

                try {
                    Http::timeout(6)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => $message,
                        'parse_mode' => 'HTML',
                        'reply_markup' => [
                            'inline_keyboard' => $keyboard,
                        ],
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Telegram order notification failed: ' . $e->getMessage());
                }
            }
        }
        // 3. Admin PWA Web Push Notification (Mobile & Desktop, even when closed)
        try {
            app(AdminWebPushService::class)->notifyNewOrder($order);
        } catch (\Throwable $e) {
            Log::warning('Admin WebPush order notification failed: ' . $e->getMessage());
        }

        // 4. Official Meta WhatsApp Cloud API Auto-Confirmation to Customer
        try {
            app(WhatsAppCloudService::class)->sendOrderConfirmation($order);
        } catch (\Throwable $e) {
            Log::warning('WhatsApp Cloud order confirmation failed: ' . $e->getMessage());
        }
    }

    public function sendTestTelegram(): array
    {
        $token = trim((string) StoreSetting::getValue('telegram_bot_token'));
        $chatId = trim((string) StoreSetting::getValue('telegram_chat_id'));

        if ($token === '' || $chatId === '') {
            return ['ok' => false, 'message' => 'Veuillez renseigner le Bot Token et le Chat ID puis enregistrer avant de tester.'];
        }

        $samplePhone = preg_replace('/[^0-9]/', '', (string) (StoreSetting::getValue('whatsapp_number') ?: '212600000000'));
        $waUrl = "https://wa.me/{$samplePhone}?text=" . urlencode('Bonjour, test de confirmation commande ADRIN.');

        try {
            $res = Http::timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => "✅ <b>Test Bot Telegram ADRIN réussi !</b>\n\nVous recevrez ici chaque nouvelle commande COD avec les boutons de confirmation WhatsApp intégrés.",
                'parse_mode' => 'HTML',
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            ['text' => '💬 Exemple bouton WhatsApp (FR)', 'url' => $waUrl],
                            ['text' => '💬 مثال زر واتساب (AR)', 'url' => $waUrl],
                        ],
                    ],
                ],
            ]);

            if ($res->successful() && ($res->json('ok') === true)) {
                return ['ok' => true, 'message' => 'Message de test envoyé sur votre Telegram avec succès !'];
            }

            return ['ok' => false, 'message' => 'Erreur Telegram : ' . ($res->json('description') ?? $res->status())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Erreur réseau : ' . $e->getMessage()];
        }
    }
}
