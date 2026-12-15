<?php

namespace App\Services;

use App\Models\AutomationLog;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MetaConversionsService
{
    public function getPixelId(): string
    {
        return trim((string) StoreSetting::getValue('meta_pixel_id', ''));
    }

    public function getAccessToken(): string
    {
        $envToken = trim((string) config('services.meta.capi_token', ''));
        if ($envToken !== '') {
            return $envToken;
        }

        $stored = trim((string) StoreSetting::getValue('meta_capi_access_token', ''));
        if ($stored === '') {
            return '';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return $stored;
        }
    }

    public function getTestEventCode(): string
    {
        return trim((string) StoreSetting::getValue('meta_capi_test_event_code', ''));
    }

    public function isEnabled(): bool
    {
        return StoreSetting::getValue('meta_capi_enabled', '0') === '1'
            && $this->getPixelId() !== ''
            && $this->getAccessToken() !== '';
    }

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

    public function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/u', trim($fullName)) ?: [];
        $fn = $parts[0] ?? '';
        $ln = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        return [$fn, $ln];
    }

    protected function sha256Normalized(string $val): string
    {
        $clean = mb_strtolower(trim($val));

        return hash('sha256', $clean);
    }

    protected function normalizeCity(string $city): string
    {
        $ascii = Str::ascii(mb_strtolower(trim($city)));

        return preg_replace('/[^a-z]/', '', $ascii) ?: mb_strtolower(trim($city));
    }

    /**
     * Resolves Facebook Click ID (_fbc cookie or fbclid query/session) and Browser ID (_fbp cookie).
     */
    public function resolveFbc(Request $request): ?string
    {
        $cookie = trim((string) $request->cookie('_fbc', ''));
        if ($cookie !== '') {
            return $cookie;
        }

        $fbclid = trim((string) ($request->query('fbclid') ?: $request->session()->get('adrin_fbclid', '')));
        if ($fbclid !== '') {
            $ts = (int) ($request->session()->get('adrin_fbclid_ts') ?: (microtime(true) * 1000));

            return "fb.1.{$ts}.{$fbclid}";
        }

        return null;
    }

    public function resolveFbp(Request $request): ?string
    {
        $cookie = trim((string) $request->cookie('_fbp', ''));

        return $cookie !== '' ? $cookie : null;
    }

    /**
     * Builds Meta CAPI user_data array with SHA-256 hashed PII + exact fbc/fbp/IP/UA signals.
     */
    public function buildUserData(Request $request, array $customer = []): array
    {
        $userData = [
            'country' => [$this->sha256Normalized('ma')],
        ];

        if (filled($request->ip())) {
            $userData['client_ip_address'] = $request->ip();
        }
        if (filled($request->userAgent())) {
            $userData['client_user_agent'] = (string) $request->userAgent();
        }

        if ($fbc = $this->resolveFbc($request)) {
            $userData['fbc'] = $fbc;
        }
        if ($fbp = $this->resolveFbp($request)) {
            $userData['fbp'] = $fbp;
        }

        $phone = $this->normalizePhone((string) ($customer['phone'] ?? ''));
        if ($phone !== '') {
            $userData['ph'] = [$this->sha256Normalized($phone)];
        }

        $name = trim((string) ($customer['name'] ?? ''));
        if ($name !== '') {
            [$fn, $ln] = $this->splitName($name);
            if ($fn !== '') {
                $userData['fn'] = [$this->sha256Normalized(Str::ascii($fn))];
            }
            if ($ln !== '') {
                $userData['ln'] = [$this->sha256Normalized(Str::ascii($ln))];
            }
        }

        $city = trim((string) ($customer['city'] ?? ''));
        if ($city !== '') {
            $userData['ct'] = [$this->sha256Normalized($this->normalizeCity($city))];
        }

        $extId = trim((string) ($customer['external_id'] ?? $request->session()->getId() ?? ''));
        if ($extId !== '') {
            $userData['external_id'] = [$this->sha256Normalized($extId)];
        }

        return $userData;
    }

    /**
     * Builds unhashed normalized Advanced Matching payload for Browser fbq('init', pixelId, userData).
     * Meta's browser pixel automatically SHA-256 hashes these fields before transmission.
     */
    public function buildBrowserAdvancedMatching(array $customer): array
    {
        $out = ['country' => 'ma'];

        $phone = $this->normalizePhone((string) ($customer['phone'] ?? ''));
        if ($phone !== '') {
            $out['ph'] = $phone;
        }

        $name = trim((string) ($customer['name'] ?? ''));
        if ($name !== '') {
            [$fn, $ln] = $this->splitName($name);
            if ($fn !== '') {
                $out['fn'] = mb_strtolower(Str::ascii($fn));
            }
            if ($ln !== '') {
                $out['ln'] = mb_strtolower(Str::ascii($ln));
            }
        }

        $city = trim((string) ($customer['city'] ?? ''));
        if ($city !== '') {
            $out['ct'] = $this->normalizeCity($city);
        }

        if (! empty($customer['external_id'])) {
            $out['external_id'] = (string) $customer['external_id'];
        }

        return $out;
    }

    public function sendEvent(
        string $eventName,
        string $eventId,
        array $customData,
        Request $request,
        array $customer = [],
        ?string $sourceUrl = null,
        bool $force = false
    ): array {
        if (! $force && ! $this->isEnabled()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'Meta CAPI désactivé.'];
        }

        return $this->sendPreparedEvent(
            eventName: $eventName,
            eventId: $eventId,
            customData: $customData,
            userData: $this->buildUserData($request, $customer),
            sourceUrl: $sourceUrl ?: $request->fullUrl(),
            force: $force
        );
    }

    /**
     * Dispatches a Meta CAPI event AFTER the HTTP response has been sent to the visitor (0ms TTFB impact).
     */
    public function deferEvent(
        string $eventName,
        string $eventId,
        array $customData,
        Request $request,
        array $customer = [],
        ?string $sourceUrl = null
    ): void {
        if (! $this->isEnabled()) {
            return;
        }

        $userData = $this->buildUserData($request, $customer);
        $resolvedUrl = $sourceUrl ?: $request->fullUrl();

        defer(function () use ($eventName, $eventId, $customData, $userData, $resolvedUrl): void {
            $this->sendPreparedEvent($eventName, $eventId, $customData, $userData, $resolvedUrl);
        })->name('meta-capi-' . strtolower($eventName));
    }

    public function sendPreparedEvent(
        string $eventName,
        string $eventId,
        array $customData,
        array $userData,
        string $sourceUrl,
        bool $force = false
    ): array {
        $pixelId = $this->getPixelId();
        $token = $this->getAccessToken();

        if (! $force && ! $this->isEnabled()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'Meta CAPI désactivé.'];
        }
        if ($pixelId === '' || $token === '') {
            return ['ok' => false, 'message' => 'Pixel ID ou Access Token CAPI manquant.'];
        }

        $event = [
            'event_name' => $eventName,
            'event_time' => time(),
            'event_id' => $eventId,
            'action_source' => 'website',
            'event_source_url' => $sourceUrl,
            'user_data' => $userData,
        ];

        if ($customData !== []) {
            $event['custom_data'] = array_merge(['currency' => 'MAD'], $customData);
        }

        $payload = ['data' => [$event]];
        $testCode = $this->getTestEventCode();
        if ($testCode !== '') {
            $payload['test_event_code'] = $testCode;
        }

        try {
            $res = Http::timeout(4)
                ->acceptJson()
                ->post("https://graph.facebook.com/v25.0/{$pixelId}/events?access_token=" . urlencode($token), $payload);

            if ($res->successful()) {
                return [
                    'ok' => true,
                    'message' => "Événement CAPI « {$eventName} » reçu par Meta (event_id: {$eventId}).",
                    'data' => $res->json(),
                ];
            }

            $err = (string) ($res->json('error.message') ?? "HTTP {$res->status()}");
            Log::warning("Meta CAPI {$eventName} failed: {$err}");

            return ['ok' => false, 'message' => "Erreur Meta CAPI : {$err}", 'data' => $res->json()];
        } catch (\Throwable $e) {
            Log::warning("Meta CAPI {$eventName} exception: " . $e->getMessage());

            return ['ok' => false, 'message' => 'Erreur réseau Meta CAPI : ' . $e->getMessage()];
        }
    }

    public function sendPurchase(Order $order, Request $request): array
    {
        $order->loadMissing('items');
        $eventId = 'purchase_' . $order->reference;

        $res = $this->sendEvent(
            eventName: 'Purchase',
            eventId: $eventId,
            customData: [
                'value' => round((float) $order->total, 2),
                'currency' => 'MAD',
                'content_type' => 'product',
                'content_ids' => $order->items->pluck('sku')->filter()->values()->all(),
                'num_items' => (int) $order->items->sum('quantity'),
                'order_id' => $order->reference,
            ],
            request: $request,
            customer: [
                'phone' => $order->customer_phone,
                'name' => $order->customer_name,
                'city' => $order->city,
                'external_id' => $order->customer_id ? "adrin_c_{$order->customer_id}" : $order->reference,
            ],
            sourceUrl: route('order.confirmation', $order->reference)
        );

        if (! ($res['skipped'] ?? false)) {
            AutomationLog::record(
                rule: 'meta_capi_purchase',
                channel: 'meta_capi',
                status: ($res['ok'] ?? false) ? 'sent' : 'failed',
                message: $res['message'] ?? 'Meta CAPI Purchase',
                orderId: $order->id,
                recipient: $this->getPixelId()
            );
        }

        return $res;
    }

    /**
     * Dispatches Purchase CAPI event AFTER checkout response is sent so customer redirect is instant.
     */
    public function deferPurchase(Order $order, Request $request): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $order->loadMissing('items');
        $eventId = 'purchase_' . $order->reference;
        $customData = [
            'value' => round((float) $order->total, 2),
            'currency' => 'MAD',
            'content_type' => 'product',
            'content_ids' => $order->items->pluck('sku')->filter()->values()->all(),
            'num_items' => (int) $order->items->sum('quantity'),
            'order_id' => $order->reference,
        ];
        $userData = $this->buildUserData($request, [
            'phone' => $order->customer_phone,
            'name' => $order->customer_name,
            'city' => $order->city,
            'external_id' => $order->customer_id ? "adrin_c_{$order->customer_id}" : $order->reference,
        ]);
        $sourceUrl = route('order.confirmation', $order->reference);
        $orderId = $order->id;
        $pixelId = $this->getPixelId();

        defer(function () use ($eventId, $customData, $userData, $sourceUrl, $orderId, $pixelId): void {
            $res = $this->sendPreparedEvent('Purchase', $eventId, $customData, $userData, $sourceUrl);
            if (! ($res['skipped'] ?? false)) {
                AutomationLog::record(
                    rule: 'meta_capi_purchase',
                    channel: 'meta_capi',
                    status: ($res['ok'] ?? false) ? 'sent' : 'failed',
                    message: $res['message'] ?? 'Meta CAPI Purchase',
                    orderId: $orderId,
                    recipient: $pixelId
                );
            }
        })->name('meta-capi-purchase');
    }

    public function sendTestEvent(Request $request): array
    {
        $res = $this->sendEvent(
            eventName: 'PageView',
            eventId: 'test_capi_' . time(),
            customData: [],
            request: $request,
            customer: [
                'name' => 'Test ADRIN',
                'city' => 'Casablanca',
                'external_id' => 'adrin_admin_test',
            ],
            sourceUrl: url('/'),
            force: true
        );

        AutomationLog::record(
            rule: 'meta_capi_test',
            channel: 'meta_capi',
            status: ($res['ok'] ?? false) ? 'sent' : 'failed',
            message: $res['message'] ?? 'Test Meta CAPI',
            recipient: $this->getPixelId()
        );

        return $res;
    }
}
