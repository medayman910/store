<?php

namespace App\Services;

use App\Models\AutomationLog;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppCloudService
{
    public function isConfigured(): bool
    {
        return $this->getPhoneNumberId() !== '' && $this->getAccessToken() !== '';
    }

    public function isEnabled(): bool
    {
        return StoreSetting::getValue('wa_cloud_enabled', '0') === '1' && $this->isConfigured();
    }

    public function getPhoneNumberId(): string
    {
        return trim((string) (config('services.whatsapp.phone_number_id') ?: StoreSetting::getValue('wa_cloud_phone_number_id', '')));
    }

    public function getApiVersion(): string
    {
        return trim((string) StoreSetting::getValue('wa_cloud_api_version', 'v25.0')) ?: 'v25.0';
    }

    public function getAccessToken(): string
    {
        $envToken = trim((string) config('services.whatsapp.access_token', ''));
        if ($envToken !== '') {
            return $envToken;
        }

        $stored = trim((string) StoreSetting::getValue('wa_cloud_access_token', ''));
        if ($stored === '') {
            return '';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return $stored;
        }
    }

    public function getVerifyToken(): string
    {
        $existing = trim((string) StoreSetting::getValue('wa_cloud_verify_token', ''));
        if ($existing !== '') {
            return $existing;
        }

        $generated = 'adrin_wa_' . bin2hex(random_bytes(8));
        StoreSetting::setValue('wa_cloud_verify_token', $generated, 'automation');

        return $generated;
    }

    /**
     * Normalizes Moroccan or international numbers to digits-only E.164 (e.g. 212645248916).
     */
    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '212' . substr($digits, 1);
        }

        return $digits;
    }

    public function sendTemplate(string $phone, string $templateName, string $lang = 'en_US', array $bodyParams = []): array
    {
        $to = $this->normalizePhone($phone);
        if ($to === '' || ! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'WhatsApp Cloud API non configuré ou numéro invalide.'];
        }

        $template = [
            'name' => $templateName,
            'language' => ['code' => $lang],
        ];

        if ($bodyParams !== []) {
            $template['components'] = [[
                'type' => 'body',
                'parameters' => array_map(
                    fn ($val) => ['type' => 'text', 'text' => (string) $val],
                    array_values($bodyParams)
                ),
            ]];
        }

        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => $template,
        ]);
    }

    public function sendText(string $phone, string $text): array
    {
        $to = $this->normalizePhone($phone);
        if ($to === '' || ! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'WhatsApp Cloud API non configuré ou numéro invalide.'];
        }

        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body' => $text,
            ],
        ]);
    }

    public function sendOrderConfirmation(Order $order): array
    {
        if (! $this->isEnabled() || StoreSetting::getValue('wa_auto_confirm_on_order', '1') !== '1') {
            return ['ok' => false, 'skipped' => true, 'message' => 'Envoi auto désactivé.'];
        }

        $template = trim((string) StoreSetting::getValue('wa_cloud_confirm_template', 'hello_world')) ?: 'hello_world';
        $lang = trim((string) StoreSetting::getValue('wa_cloud_confirm_lang', 'en_US')) ?: 'en_US';

        $params = $template === 'hello_world'
            ? []
            : [
                $order->customer_name,
                $order->reference,
                number_format((float) $order->total, 0, ',', ' ') . ' MAD',
                $order->city,
            ];

        $res = $this->sendTemplate((string) $order->customer_phone, $template, $lang, $params);

        AutomationLog::record(
            rule: 'whatsapp_order_confirm',
            channel: 'whatsapp',
            status: $res['ok'] ? 'sent' : 'failed',
            message: $res['ok']
                ? "Template « {$template} » envoyé pour {$order->reference}."
                : ($res['message'] ?? 'Échec envoi WhatsApp.'),
            orderId: $order->id,
            recipient: $this->normalizePhone((string) $order->customer_phone),
            payload: $res['data'] ?? null
        );

        return $res;
    }

    public function sendReviewRequest(Order $order): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'message' => 'WhatsApp Cloud API inactif.'];
        }

        $order->loadMissing('items.product');
        $firstSlug = $order->items->first()?->product?->slug;
        $reviewUrl = $firstSlug ? url("/produit/{$firstSlug}#pdpReviews") : url('/collections');

        $template = trim((string) StoreSetting::getValue('wa_cloud_review_template', ''));
        $lang = trim((string) StoreSetting::getValue('wa_cloud_confirm_lang', 'fr')) ?: 'fr';

        if ($template !== '') {
            $res = $this->sendTemplate((string) $order->customer_phone, $template, $lang, [
                $order->customer_name,
                $order->reference,
                $reviewUrl,
            ]);
        } else {
            $msg = "Bonjour {$order->customer_name} ✨ Merci d’avoir choisi ADRIN ({$order->reference}). Votre avis compte énormément pour notre atelier — partagez votre retour ici : {$reviewUrl}";
            $res = $this->sendText((string) $order->customer_phone, $msg);
        }

        AutomationLog::record(
            rule: 'whatsapp_review_request',
            channel: 'whatsapp',
            status: $res['ok'] ? 'sent' : 'failed',
            message: $res['ok'] ? "Demande d’avis envoyée pour {$order->reference}." : ($res['message'] ?? 'Échec.'),
            orderId: $order->id,
            recipient: $this->normalizePhone((string) $order->customer_phone)
        );

        return $res;
    }

    public function sendTestMessage(string $phone): array
    {
        $template = trim((string) StoreSetting::getValue('wa_cloud_confirm_template', 'hello_world')) ?: 'hello_world';
        $lang = trim((string) StoreSetting::getValue('wa_cloud_confirm_lang', 'en_US')) ?: 'en_US';
        $params = $template === 'hello_world' ? [] : ['Client Test', 'ADR-TEST-001', '1 490 MAD', 'Casablanca'];

        $res = $this->sendTemplate($phone, $template, $lang, $params);

        AutomationLog::record(
            rule: 'whatsapp_test',
            channel: 'whatsapp',
            status: $res['ok'] ? 'sent' : 'failed',
            message: $res['ok'] ? "Message test ({$template}) envoyé avec succès." : ($res['message'] ?? 'Échec test.'),
            recipient: $this->normalizePhone($phone),
            payload: $res['data'] ?? null
        );

        return $res;
    }

    protected function postMessage(array $body): array
    {
        $version = $this->getApiVersion();
        $phoneId = $this->getPhoneNumberId();
        $token = $this->getAccessToken();

        try {
            $res = Http::withToken($token)
                ->timeout(10)
                ->acceptJson()
                ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", $body);

            if ($res->successful()) {
                return [
                    'ok' => true,
                    'message' => 'Message WhatsApp envoyé avec succès.',
                    'data' => $res->json(),
                ];
            }

            $errMsg = (string) ($res->json('error.message') ?? "HTTP {$res->status()}");
            Log::warning("WhatsApp Cloud API error: {$errMsg}");

            return [
                'ok' => false,
                'message' => "Erreur Meta WhatsApp : {$errMsg}",
                'data' => $res->json(),
            ];
        } catch (\Throwable $e) {
            Log::warning('WhatsApp Cloud API exception: ' . $e->getMessage());

            return [
                'ok' => false,
                'message' => 'Erreur réseau Meta API : ' . $e->getMessage(),
            ];
        }
    }
}
