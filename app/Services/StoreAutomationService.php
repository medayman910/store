<?php

namespace App\Services;

use App\Models\AbandonedCheckout;
use App\Models\AutomationLog;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StoreAutomationService
{
    public function __construct(
        protected OrderLifecycleService $lifecycle,
        protected WhatsAppCloudService $wa,
        protected AdminWebPushService $push
    ) {}

    public function runScheduledRules(): array
    {
        return [
            'late_orders' => $this->runLateOrderAlerts(),
            'low_stock' => $this->runLowStockAlerts(),
            'auto_cancelled' => $this->runAutoCancelUnreachable(),
            'review_requests' => $this->runPostDeliveryReviewRequests(),
            'abandoned_alerts' => $this->runAbandonedCheckoutAlerts(),
        ];
    }

    public function runAbandonedCheckoutAlerts(): int
    {
        if (StoreSetting::getValue('auto_abandoned_alert_enabled', '1') !== '1') {
            return 0;
        }

        $minutes = max(10, (int) StoreSetting::getValue('auto_abandoned_minutes', 30));
        $cutoff = now()->subMinutes($minutes);

        $drafts = AbandonedCheckout::query()
            ->where('status', 'abandoned')
            ->where('last_activity_at', '<=', $cutoff)
            ->where('last_activity_at', '>=', now()->subHours(24))
            ->get();

        $alerted = 0;
        foreach ($drafts as $draft) {
            $already = AutomationLog::where('rule', 'abandoned_checkout_alert')
                ->where('recipient', (string) $draft->id)
                ->exists();
            if ($already) {
                continue;
            }

            $totalFmt = number_format((float) $draft->estimated_total, 0, ',', ' ');
            $name = $draft->customer_name ?: 'Client';
            $city = $draft->city ?: 'Maroc';
            $waUrl = $draft->buildWhatsAppRecoveryUrl();

            $this->sendTelegram(
                "🛒 <b>Panier abandonné ADRIN (+{$minutes} min)</b>\n"
                . "Client : <b>" . e($name) . "</b> (" . e($city) . ")\n"
                . "Tél : <code>" . e($draft->customer_phone) . "</code>\n"
                . "Modèle : " . e($draft->primary_item_summary ?: 'Sélection ADRIN') . "\n"
                . "Valeur : <b>{$totalFmt} MAD</b>\n"
                . "💬 <a href=\"{$waUrl}\">Relancer sur WhatsApp en 1 clic</a>"
            );

            $this->push->sendToSubscriptions(\App\Models\PushSubscription::all(), [
                'title' => "🛒 Panier abandonné ({$totalFmt} MAD)",
                'body' => "{$name} ({$draft->customer_phone}) — " . ($draft->primary_item_summary ?: 'Panier ADRIN'),
                'url' => url('/admin/abandoned-checkouts'),
                'tag' => "abandoned-{$draft->id}",
                'icon' => asset('images/admin-pwa-icon-192.png'),
                'badge' => asset('images/admin-pwa-icon-192.png'),
            ]);

            AutomationLog::record(
                rule: 'abandoned_checkout_alert',
                channel: 'telegram+push',
                status: 'sent',
                message: "Alerte panier abandonné envoyée pour {$name} ({$draft->customer_phone}) — {$totalFmt} MAD.",
                recipient: (string) $draft->id
            );
            $alerted++;
        }

        return $alerted;
    }

    public function runLateOrderAlerts(): int
    {
        if (StoreSetting::getValue('auto_late_order_enabled', '1') !== '1') {
            return 0;
        }

        $minutes = max(5, (int) StoreSetting::getValue('auto_late_order_minutes', 30));
        $cutoff = now()->subMinutes($minutes);

        $orders = Order::query()
            ->whereIn('commercial_status', ['new', 'confirmation_pending'])
            ->where('created_at', '<=', $cutoff)
            ->where('created_at', '>=', now()->subDays(3))
            ->get();

        $alerted = 0;
        foreach ($orders as $order) {
            $already = AutomationLog::where('rule', 'late_order_alert')
                ->where('order_id', $order->id)
                ->exists();
            if ($already) {
                continue;
            }

            $totalFmt = number_format((float) $order->total, 0, ',', ' ');
            $this->sendTelegram(
                "⏰ <b>Commande en attente (+{$minutes} min)</b>\n"
                . "Réf : <code>{$order->reference}</code>\n"
                . "Client : " . e($order->customer_name) . " ({$order->city})\n"
                . "Tél : <code>" . e($order->customer_phone) . "</code>\n"
                . "Total : <b>{$totalFmt} MAD</b>"
            );

            $this->push->sendToSubscriptions(\App\Models\PushSubscription::all(), [
                'title' => "⏰ Commande en attente : {$order->reference}",
                'body' => "{$order->customer_name} ({$order->city}) attend une confirmation depuis +{$minutes} min.",
                'url' => url('/admin/confirmation-center'),
                'tag' => "late-order-{$order->id}",
                'icon' => asset('images/admin-pwa-icon-192.png'),
                'badge' => asset('images/admin-pwa-icon-192.png'),
            ]);

            AutomationLog::record(
                rule: 'late_order_alert',
                channel: 'telegram+push',
                status: 'sent',
                message: "Alerte retard (+{$minutes} min) envoyée pour {$order->reference}.",
                orderId: $order->id
            );
            $alerted++;
        }

        return $alerted;
    }

    public function runLowStockAlerts(): int
    {
        if (StoreSetting::getValue('auto_low_stock_enabled', '1') !== '1') {
            return 0;
        }

        $threshold = max(0, (int) StoreSetting::getValue('auto_low_stock_threshold', 3));
        $variants = ProductVariant::with(['product', 'color'])
            ->where('is_active', true)
            ->where('stock_quantity', '<=', $threshold)
            ->get();

        $alerted = 0;
        foreach ($variants as $v) {
            $skuKey = (string) ($v->sku ?: "VAR-{$v->id}");
            $alreadyToday = AutomationLog::where('rule', 'low_stock_alert')
                ->where('recipient', $skuKey)
                ->where('created_at', '>=', now()->subDay())
                ->exists();
            if ($alreadyToday) {
                continue;
            }

            $name = $v->product?->name_fr ?? 'Produit';
            $color = $v->color?->name_fr ?? '';
            $this->sendTelegram(
                "📦 <b>Alerte Stock Bas ADRIN</b>\n"
                . "Modèle : <b>" . e($name) . "</b>" . ($color ? ' (' . e($color) . ')' : '') . "\n"
                . "SKU : <code>" . e($skuKey) . "</code>\n"
                . "Stock restant : <b>{$v->stock_quantity} pièce(s)</b>"
            );

            AutomationLog::record(
                rule: 'low_stock_alert',
                channel: 'telegram',
                status: 'sent',
                message: "Stock bas ({$v->stock_quantity}) détecté pour {$name} {$color} ({$skuKey}).",
                recipient: $skuKey
            );
            $alerted++;
        }

        return $alerted;
    }

    public function runAutoCancelUnreachable(): int
    {
        if (StoreSetting::getValue('auto_cancel_unreachable_enabled', '0') !== '1') {
            return 0;
        }

        $hours = max(24, (int) StoreSetting::getValue('auto_cancel_unreachable_hours', 72));
        $orders = Order::with('items')
            ->where('commercial_status', 'confirmation_pending')
            ->where('confirmation_attempts', '>=', 3)
            ->where('created_at', '<=', now()->subHours($hours))
            ->get();

        $cancelled = 0;
        foreach ($orders as $order) {
            $this->lifecycle->transition(
                $order,
                'commercial',
                'cancelled',
                "Annulation automatique après {$hours}h injoignable ({$order->confirmation_attempts} tentatives)."
            );

            foreach ($order->items as $item) {
                if ($item->product_variant_id) {
                    ProductVariant::whereKey($item->product_variant_id)->increment('stock_quantity', (int) $item->quantity);
                }
            }

            AutomationLog::record(
                rule: 'auto_cancel_unreachable',
                channel: 'system',
                status: 'success',
                message: "Commande {$order->reference} annulée automatiquement après {$hours}h injoignable et stock restauré.",
                orderId: $order->id
            );
            $cancelled++;
        }

        return $cancelled;
    }

    public function runPostDeliveryReviewRequests(): int
    {
        if (StoreSetting::getValue('auto_review_request_enabled', '0') !== '1' || ! $this->wa->isEnabled()) {
            return 0;
        }

        $hours = max(12, (int) StoreSetting::getValue('auto_review_delay_hours', 48));
        $orders = Order::query()
            ->where('logistics_status', 'delivered')
            ->where('updated_at', '<=', now()->subHours($hours))
            ->where('updated_at', '>=', now()->subDays(14))
            ->get();

        $sent = 0;
        foreach ($orders as $order) {
            $already = AutomationLog::where('rule', 'whatsapp_review_request')
                ->where('order_id', $order->id)
                ->exists();
            if ($already) {
                continue;
            }

            $res = $this->wa->sendReviewRequest($order);
            if ($res['ok'] ?? false) {
                $sent++;
            }
        }

        return $sent;
    }

    public function sendDailyDigest(bool $force = false): array
    {
        if (! $force && StoreSetting::getValue('auto_daily_digest_enabled', '1') !== '1') {
            return ['ok' => false, 'message' => 'Bilan quotidien désactivé dans les réglages.'];
        }

        $today = now('Africa/Casablanca')->startOfDay();
        $todayOrders = Order::where('created_at', '>=', $today)->get();
        $totalCount = $todayOrders->count();
        $confirmedCount = $todayOrders->whereIn('commercial_status', ['confirmed', 'completed'])->count();
        $pendingCount = Order::whereIn('commercial_status', ['new', 'confirmation_pending'])->count();
        $revenue = (float) $todayOrders->whereNotIn('commercial_status', ['cancelled'])->sum('total');
        $confirmRate = $totalCount > 0 ? round(($confirmedCount / $totalCount) * 100) : 0;
        $lowStockCount = ProductVariant::where('is_active', true)->where('stock_quantity', '<=', 3)->count();

        $dateStr = now('Africa/Casablanca')->format('d/m/Y');
        $revFmt = number_format($revenue, 0, ',', ' ');

        $html = "📊 <b>Bilan Quotidien ADRIN · {$dateStr}</b>\n"
            . "━━━━━━━━━━━━━━━\n"
            . "🛍 Commandes du jour : <b>{$totalCount}</b>\n"
            . "✅ Confirmées : <b>{$confirmedCount}</b> ({$confirmRate}%)\n"
            . "💰 CA potentiel jour : <b>{$revFmt} MAD</b>\n"
            . "⏳ En attente total : <b>{$pendingCount}</b>\n"
            . "📦 Variantes stock bas (≤3) : <b>{$lowStockCount}</b>\n"
            . "━━━━━━━━━━━━━━━\n"
            . "🔗 <a href=\"" . url('/admin') . "\">Ouvrir ADRIN Atelier</a>";

        $sent = $this->sendTelegram($html);

        AutomationLog::record(
            rule: 'daily_digest',
            channel: 'telegram',
            status: $sent ? 'sent' : 'failed',
            message: $sent
                ? "Bilan quotidien envoyé ({$totalCount} cmd, {$revFmt} MAD)."
                : 'Telegram non configuré ou échec d’envoi du bilan quotidien.'
        );

        return [
            'ok' => $sent,
            'message' => $sent
                ? "Bilan quotidien envoyé sur Telegram ({$totalCount} commande(s), {$revFmt} MAD)."
                : 'Veuillez activer et configurer le Bot Telegram dans Paramètres avant d’envoyer le bilan.',
        ];
    }

    protected function sendTelegram(string $html): bool
    {
        if (StoreSetting::getValue('telegram_enabled') !== '1') {
            return false;
        }
        $token = trim((string) StoreSetting::getValue('telegram_bot_token'));
        $chatId = trim((string) StoreSetting::getValue('telegram_chat_id'));
        if ($token === '' || $chatId === '') {
            return false;
        }

        try {
            $res = Http::timeout(6)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $html,
                'parse_mode' => 'HTML',
            ]);

            return $res->successful() && ($res->json('ok') === true);
        } catch (\Throwable $e) {
            Log::warning('Automation Telegram error: ' . $e->getMessage());

            return false;
        }
    }
}
