<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

class AdminWebPushService
{
    /**
     * Returns ['publicKey' => string, 'privateKey' => string, 'subject' => string].
     * Uses .env config if set, otherwise auto-generates and stores a persistent VAPID keypair in StoreSetting.
     */
    public function getVapidConfig(): array
    {
        $subject = trim((string) config('services.webpush.subject', '')) ?: url('/');
        $publicKey = trim((string) config('services.webpush.public_key', ''));
        $privateKey = trim((string) config('services.webpush.private_key', ''));

        if ($publicKey !== '' && $privateKey !== '') {
            return [
                'subject' => $subject,
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ];
        }

        $storedPub = trim((string) StoreSetting::getValue('webpush_vapid_public_key', ''));
        $storedPrivEnc = trim((string) StoreSetting::getValue('webpush_vapid_private_key', ''));

        if ($storedPub !== '' && $storedPrivEnc !== '') {
            try {
                return [
                    'subject' => $subject,
                    'publicKey' => $storedPub,
                    'privateKey' => Crypt::decryptString($storedPrivEnc),
                ];
            } catch (\Throwable $e) {
                Log::warning('Failed to decrypt stored VAPID private key, regenerating: ' . $e->getMessage());
            }
        }

        $keys = $this->generateVapidKeys();
        StoreSetting::setValue('webpush_vapid_public_key', $keys['publicKey'], 'push');
        StoreSetting::setValue('webpush_vapid_private_key', Crypt::encryptString($keys['privateKey']), 'push');

        return [
            'subject' => $subject,
            'publicKey' => $keys['publicKey'],
            'privateKey' => $keys['privateKey'],
        ];
    }

    protected function generateVapidKeys(): array
    {
        try {
            return VAPID::createVapidKeys();
        } catch (\Throwable $e) {
            // Fallback for Windows OpenSSL environments requiring explicit 'config' path
            $configPath = null;
            foreach ([
                dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
                dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'openssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
                'C:\\xampp\\php\\extras\\ssl\\openssl.cnf',
                'C:\\xampp\\apache\\conf\\openssl.cnf',
            ] as $candidate) {
                if (is_file($candidate)) {
                    $configPath = $candidate;
                    break;
                }
            }

            $options = [
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
            ];
            if ($configPath !== null) {
                $options['config'] = $configPath;
            }

            $key = openssl_pkey_new($options);
            if ($key === false) {
                throw $e;
            }

            $details = openssl_pkey_get_details($key);
            if (! is_array($details) || empty($details['ec']['x']) || empty($details['ec']['y']) || empty($details['ec']['d'])) {
                throw $e;
            }

            $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
            $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
            $d = str_pad($details['ec']['d'], 32, "\0", STR_PAD_LEFT);

            return [
                'publicKey' => rtrim(strtr(base64_encode("\x04" . $x . $y), '+/', '-_'), '='),
                'privateKey' => rtrim(strtr(base64_encode($d), '+/', '-_'), '='),
            ];
        }
    }

    public function getPublicKey(): string
    {
        try {
            return $this->getVapidConfig()['publicKey'];
        } catch (\Throwable $e) {
            Log::warning('Unable to obtain VAPID public key: ' . $e->getMessage());

            return '';
        }
    }

    public function subscribe(User $user, array $data, ?string $userAgent = null): PushSubscription
    {
        $endpoint = trim((string) ($data['endpoint'] ?? ''));
        $hash = hash('sha256', $endpoint);

        return PushSubscription::updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id' => $user->id,
                'endpoint' => $endpoint,
                'public_key' => trim((string) ($data['keys']['p256dh'] ?? $data['public_key'] ?? '')),
                'auth_token' => trim((string) ($data['keys']['auth'] ?? $data['auth_token'] ?? '')),
                'content_encoding' => trim((string) ($data['contentEncoding'] ?? $data['content_encoding'] ?? 'aes128gcm')) ?: 'aes128gcm',
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 250) : null,
            ]
        );
    }

    public function unsubscribe(User $user, string $endpoint): void
    {
        PushSubscription::where('user_id', $user->id)
            ->where('endpoint_hash', hash('sha256', trim($endpoint)))
            ->delete();
    }

    public function notifyNewOrder(Order $order): array
    {
        $order->loadMissing('items');
        $totalFmt = number_format((float) $order->total, 0, ',', ' ');
        $itemsSummary = $order->items
            ->map(fn ($i) => $i->product_name . ' ×' . (int) $i->quantity)
            ->implode(', ');

        return $this->sendToSubscriptions(
            PushSubscription::all(),
            [
                'title' => "🛍 Nouvelle commande {$order->reference}",
                'body' => "{$order->customer_name} ({$order->city}) · {$totalFmt} MAD" . ($itemsSummary ? " — {$itemsSummary}" : ''),
                'url' => url("/admin/orders/{$order->id}"),
                'tag' => "adrin-order-{$order->id}",
                'icon' => asset('images/admin-pwa-icon-192.png'),
                'badge' => asset('images/admin-pwa-icon-192.png'),
            ]
        );
    }

    public function sendTestToUser(User $user): array
    {
        $subs = PushSubscription::where('user_id', $user->id)->get();

        return $this->sendToSubscriptions($subs, [
            'title' => '✅ ADRIN · Notifications actives',
            'body' => 'Vous recevrez ici chaque nouvelle commande COD en temps réel.',
            'url' => url('/admin/orders'),
            'tag' => 'adrin-test-' . time(),
            'icon' => asset('images/admin-pwa-icon-192.png'),
            'badge' => asset('images/admin-pwa-icon-192.png'),
        ]);
    }

    /**
     * @param  Collection<int, PushSubscription>  $subscriptions
     */
    public function sendToSubscriptions(Collection $subscriptions, array $payload): array
    {
        if ($subscriptions->isEmpty()) {
            return ['sent' => 0, 'failed' => 0, 'expired' => 0];
        }

        try {
            $vapid = $this->getVapidConfig();
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => $vapid['subject'],
                    'publicKey' => $vapid['publicKey'],
                    'privateKey' => $vapid['privateKey'],
                ],
            ], [
                'TTL' => 3600,
                'urgency' => 'high',
            ]);
            $webPush->setReuseVAPIDHeaders(true);

            $encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            foreach ($subscriptions as $sub) {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $sub->endpoint,
                        'publicKey' => $sub->public_key,
                        'authToken' => $sub->auth_token,
                        'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                    ]),
                    $encodedPayload
                );
            }

            $sent = 0;
            $failed = 0;
            $expired = 0;

            foreach ($webPush->flush() as $report) {
                $endpointHash = hash('sha256', $report->getEndpoint());
                if ($report->isSuccess()) {
                    $sent++;
                    PushSubscription::where('endpoint_hash', $endpointHash)
                        ->update(['last_notified_at' => now()]);
                } elseif ($report->isSubscriptionExpired()) {
                    $expired++;
                    PushSubscription::where('endpoint_hash', $endpointHash)->delete();
                } else {
                    $failed++;
                    Log::warning('Admin WebPush failed: ' . $report->getReason());
                }
            }

            return ['sent' => $sent, 'failed' => $failed, 'expired' => $expired];
        } catch (\Throwable $e) {
            Log::warning('Admin WebPush error: ' . $e->getMessage());

            return ['sent' => 0, 'failed' => $subscriptions->count(), 'expired' => 0];
        }
    }
}
