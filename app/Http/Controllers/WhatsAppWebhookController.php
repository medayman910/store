<?php

namespace App\Http\Controllers;

use App\Models\AutomationLog;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\OrderLifecycleService;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function __construct(
        protected WhatsAppCloudService $wa,
        protected OrderLifecycleService $lifecycle
    ) {}

    /**
     * Meta Webhook verification handshake (GET /api/whatsapp/webhook).
     */
    public function verify(Request $request): Response
    {
        $mode = (string) $request->query('hub_mode', '');
        $token = (string) $request->query('hub_verify_token', '');
        $challenge = (string) $request->query('hub_challenge', '');

        $expected = $this->wa->getVerifyToken();

        if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
            return response($challenge, 200, ['Content-Type' => 'text/plain']);
        }

        return response('Forbidden', 403);
    }

    /**
     * Meta Webhook incoming customer messages & quick-reply button taps (POST /api/whatsapp/webhook).
     */
    public function handle(Request $request)
    {
        $payload = $request->all();
        $entries = (array) ($payload['entry'] ?? []);

        foreach ($entries as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);
                foreach ((array) ($value['messages'] ?? []) as $msg) {
                    $this->processIncomingMessage((array) $msg);
                }
            }
        }

        return response()->json(['ok' => true]);
    }

    protected function processIncomingMessage(array $msg): void
    {
        $fromRaw = (string) ($msg['from'] ?? '');
        $fromDigits = $this->wa->normalizePhone($fromRaw);
        if ($fromDigits === '') {
            return;
        }

        $text = $this->extractReplyText($msg);
        $clean = mb_strtolower(trim($text));
        if ($clean === '') {
            return;
        }

        $order = $this->findLatestOpenOrderForPhone($fromDigits);
        if (! $order) {
            AutomationLog::record(
                rule: 'whatsapp_webhook_unmatched',
                channel: 'whatsapp',
                status: 'skipped',
                message: "Message reçu (« {$text} ») sans commande en attente associée.",
                recipient: $fromDigits
            );

            return;
        }

        // 1. Auto-Confirm keywords (FR / AR / Darija / Quick-reply buttons)
        if ($this->isConfirmIntent($clean)) {
            $this->lifecycle->transition(
                $order,
                'commercial',
                'confirmed',
                "Confirmation automatique par la cliente via WhatsApp (« {$text} »)."
            );

            AutomationLog::record(
                rule: 'whatsapp_webhook_confirm',
                channel: 'whatsapp',
                status: 'success',
                message: "Commande {$order->reference} confirmée automatiquement suite à la réponse « {$text} ».",
                orderId: $order->id,
                recipient: $fromDigits
            );

            $this->wa->sendText(
                $fromDigits,
                "✅ Merci {$order->customer_name} ! Votre commande ADRIN ({$order->reference}) est confirmée et passe en préparation dans notre atelier.\n\nشكراً {$order->customer_name}، تم تأكيد طلبك بنجاح ({$order->reference}) وسنشرع في تجهيزه فوراً."
            );

            $this->notifyTelegramAdmin("✅ <b>Confirmation auto WhatsApp</b>\nCommande <code>{$order->reference}</code> ({$order->customer_name}) confirmée automatiquement par la cliente.");

            return;
        }

        // 2. Cancel intent -> notify admin (or auto-cancel if enabled)
        if ($this->isCancelIntent($clean)) {
            $autoCancel = StoreSetting::getValue('wa_auto_cancel_on_reply', '0') === '1';
            if ($autoCancel) {
                $this->lifecycle->transition(
                    $order,
                    'commercial',
                    'cancelled',
                    "Annulation demandée via WhatsApp (« {$text} »)."
                );
            }

            AutomationLog::record(
                rule: 'whatsapp_webhook_cancel',
                channel: 'whatsapp',
                status: 'success',
                message: $autoCancel
                    ? "Commande {$order->reference} annulée automatiquement (« {$text} »)."
                    : "Demande d’annulation reçue pour {$order->reference} (« {$text} ») — alerte équipe envoyée.",
                orderId: $order->id,
                recipient: $fromDigits
            );

            $this->notifyTelegramAdmin("⚠️ <b>Demande annulation WhatsApp</b>\nCommande <code>{$order->reference}</code> ({$order->customer_name})\nRéponse : « " . e($text) . ' »');

            return;
        }

        // 3. Address edit or free-text question -> forward immediately to team on Telegram
        AutomationLog::record(
            rule: 'whatsapp_webhook_message',
            channel: 'whatsapp',
            status: 'success',
            message: "Réponse cliente pour {$order->reference} : « {$text} » (transmise à l’équipe).",
            orderId: $order->id,
            recipient: $fromDigits
        );

        $this->notifyTelegramAdmin("💬 <b>Message cliente WhatsApp</b>\nCommande : <code>{$order->reference}</code> ({$order->customer_name})\nTél : <code>{$order->customer_phone}</code>\nMessage : « " . e($text) . ' »');
    }

    protected function extractReplyText(array $msg): string
    {
        return trim((string) (
            $msg['button']['text']
            ?? $msg['button']['payload']
            ?? $msg['interactive']['button_reply']['title']
            ?? $msg['interactive']['button_reply']['id']
            ?? $msg['interactive']['list_reply']['title']
            ?? $msg['text']['body']
            ?? ''
        ));
    }

    protected function findLatestOpenOrderForPhone(string $e164Digits): ?Order
    {
        $suffix = substr($e164Digits, -9);

        return Order::query()
            ->whereIn('commercial_status', ['new', 'confirmation_pending'])
            ->where(function ($q) use ($e164Digits, $suffix) {
                $q->where('customer_phone', 'like', "%{$suffix}%")
                    ->orWhere('customer_phone', $e164Digits);
            })
            ->latest('id')
            ->first();
    }

    protected function isConfirmIntent(string $clean): bool
    {
        foreach (['1', 'oui', 'ok', 'confirm', 'confirmer', 'je confirme', 'valider', 'نعم', 'تأكيد', 'أؤكد', 'اؤكد', 'واخا', 'موافق', 'اييه', 'yes'] as $kw) {
            if ($clean === $kw || str_contains($clean, $kw)) {
                return true;
            }
        }

        return false;
    }

    protected function isCancelIntent(string $clean): bool
    {
        foreach (['3', 'annuler', 'annule', 'non', 'cancel', 'إلغاء', 'الغاء', 'لا أريد', 'لا اريد'] as $kw) {
            if ($clean === $kw || str_contains($clean, $kw)) {
                return true;
            }
        }

        return false;
    }

    protected function notifyTelegramAdmin(string $html): void
    {
        if (StoreSetting::getValue('telegram_enabled') !== '1') {
            return;
        }
        $token = trim((string) StoreSetting::getValue('telegram_bot_token'));
        $chatId = trim((string) StoreSetting::getValue('telegram_chat_id'));
        if ($token === '' || $chatId === '') {
            return;
        }

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $html,
                'parse_mode' => 'HTML',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Webhook Telegram forward failed: ' . $e->getMessage());
        }
    }
}
