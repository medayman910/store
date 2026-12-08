<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Models\User;
use App\Services\AdminWebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebPushTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_push_endpoints(): void
    {
        $this->getJson('/admin/push/status')->assertUnauthorized();
        $this->postJson('/admin/push/subscribe', [])->assertUnauthorized();
    }

    public function test_admin_can_fetch_vapid_public_key_and_subscribe_unsubscribe(): void
    {
        $admin = User::factory()->create();

        $statusRes = $this->actingAs($admin)->getJson('/admin/push/status');
        $statusRes->assertOk()->assertJsonStructure(['public_key', 'subscriptions_count']);
        $this->assertNotEmpty($statusRes->json('public_key'));

        // Calling status again must return the exact same persisted VAPID public key
        $statusRes2 = $this->actingAs($admin)->getJson('/admin/push/status');
        $this->assertSame($statusRes->json('public_key'), $statusRes2->json('public_key'));

        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-device-endpoint-123';
        $this->actingAs($admin)
            ->postJson('/admin/push/subscribe', [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                    'auth' => 'tBHItJI5svbpez7KI4CCXg',
                ],
                'contentEncoding' => 'aes128gcm',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(1, PushSubscription::where('user_id', $admin->id)->count());

        $this->actingAs($admin)
            ->postJson('/admin/push/unsubscribe', ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(0, PushSubscription::where('user_id', $admin->id)->count());
    }

    public function test_vapid_keypair_is_valid_and_persistent(): void
    {
        $svc = app(AdminWebPushService::class);
        $first = $svc->getVapidConfig();
        $second = $svc->getVapidConfig();

        $this->assertNotEmpty($first['publicKey']);
        $this->assertNotEmpty($first['privateKey']);
        $this->assertSame($first['publicKey'], $second['publicKey']);
        $this->assertSame($first['privateKey'], $second['privateKey']);
    }
}
