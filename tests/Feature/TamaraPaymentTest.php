<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\Payments\TamaraGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TamaraPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payments.test_mode' => false,
            'services.tamara.api_token' => 'tamara_api_token',
            'services.tamara.api_url' => 'https://api-sandbox.tamara.co',
            'services.tamara.notification_token' => 'tamara_notification_key',
        ]);
    }

    public function test_approved_notification_authorises_the_order_and_marks_it_paid(): void
    {
        Http::fake(['api-sandbox.tamara.co/orders/tam_1/authorise' => Http::response(['order_id' => 'tam_1', 'status' => 'authorised'])]);
        $order = Order::factory()->create(['payment_method' => 'tamara']);

        $this->postJson('/api/webhooks/tamara?tamaraToken='.$this->notificationToken('tamara_notification_key'), $this->approvedEvent($order))
            ->assertOk();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api-sandbox.tamara.co/orders/tam_1/authorise'
            && $request->hasHeader('Authorization', 'Bearer tamara_api_token'));
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_approved_notification_does_not_mark_paid_when_authorise_fails(): void
    {
        Http::fake(['api-sandbox.tamara.co/*' => Http::response(['message' => 'Order is expired'], 400)]);
        $order = Order::factory()->create(['payment_method' => 'tamara']);

        $this->postJson('/api/webhooks/tamara?tamaraToken='.$this->notificationToken('tamara_notification_key'), $this->approvedEvent($order))
            ->assertOk();

        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_notification_signed_with_another_key_is_rejected(): void
    {
        Http::fake();
        $order = Order::factory()->create(['payment_method' => 'tamara']);

        $this->postJson('/api/webhooks/tamara?tamaraToken='.$this->notificationToken('forged_key'), $this->approvedEvent($order))
            ->assertForbidden();

        Http::assertNothingSent();
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_order_status_authorises_an_approved_tamara_order_on_return(): void
    {
        $order = Order::factory()->create(['payment_method' => 'tamara']);
        Http::fake([
            "api-sandbox.tamara.co/merchants/orders/reference-id/{$order->number}" => Http::response([
                'order_id' => 'tam_1',
                'order_reference_id' => $order->number,
                'status' => 'approved',
            ]),
            'api-sandbox.tamara.co/orders/tam_1/authorise' => Http::response(['order_id' => 'tam_1', 'status' => 'authorised']),
        ]);

        $this->getJson("/api/orders/{$order->number}/status")
            ->assertOk()
            ->assertJsonPath('paymentStatus', 'paid')
            ->assertJsonPath('status', 'confirmed');
    }

    public function test_rejected_checkout_reports_tamara_error_details(): void
    {
        Http::fake(['api-sandbox.tamara.co/checkout' => Http::response([
            'message' => 'Invalid request',
            'errors' => [['error_code' => 'total_amount_invalid_limit']],
        ], 400)]);

        $session = app(TamaraGateway::class)->createSession(Order::factory()->create(['payment_method' => 'tamara']));

        $this->assertNull($session['paymentUrl']);
        $this->assertSame('Invalid request (total_amount_invalid_limit)', $session['error']);
    }

    /**
     * @return array<string, mixed>
     */
    private function approvedEvent(Order $order): array
    {
        return ['order_id' => 'tam_1', 'order_reference_id' => $order->number, 'event_type' => 'order_approved'];
    }

    private function notificationToken(string $key): string
    {
        $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $header = $encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $encode(json_encode(['exp' => time() + 300, 'iat' => time()]));

        return "{$header}.{$body}.".$encode(hash_hmac('sha256', "{$header}.{$body}", $key, true));
    }
}
