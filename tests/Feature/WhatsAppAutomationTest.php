<?php

namespace Tests\Feature;

use App\Models\AutomationLog;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_webhook_verification_handshake(): void
    {
        StoreSetting::setValue('wa_cloud_verify_token', 'adrin_secret_verify_99', 'automation');

        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=adrin_secret_verify_99&hub_challenge=CHALLENGE_OK')
            ->assertOk()
            ->assertSee('CHALLENGE_OK');

        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=NO')
            ->assertForbidden();
    }

    public function test_inbound_whatsapp_reply_auto_confirms_customer_order(): void
    {
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.123']]], 200)]);

        StoreSetting::setValue('wa_cloud_enabled', '1', 'automation');
        StoreSetting::setValue('wa_cloud_phone_number_id', '1489917740873479', 'automation');
        StoreSetting::setValue('wa_cloud_access_token', 'TEST_TOKEN', 'automation');

        $order = Order::create([
            'reference' => 'ADR-2026-WA01',
            'customer_name' => 'Salma Bennani',
            'customer_phone' => '0645248916',
            'city' => 'Casablanca',
            'address' => 'Maarif',
            'status' => 'nouvelle',
            'commercial_status' => 'new',
            'fulfillment_status' => 'stock_allocation',
            'logistics_status' => 'not_shipped',
            'financial_status' => 'unpaid',
            'payment_method' => 'cod',
            'subtotal' => 1490,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 1490,
            'total_cost' => 350,
        ]);

        // Simulate Meta Webhook POST when customer replies "نعم" on WhatsApp
        $this->postJson('/api/whatsapp/webhook', [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'from' => '212645248916',
                            'type' => 'text',
                            'text' => ['body' => 'نعم أؤكد الطلب'],
                        ]],
                    ],
                ]],
            ]],
        ])->assertOk()->assertJson(['ok' => true]);

        $order->refresh();
        $this->assertSame('confirmed', $order->commercial_status);
        $this->assertSame(1, AutomationLog::where('rule', 'whatsapp_webhook_confirm')->where('order_id', $order->id)->count());
    }
}
