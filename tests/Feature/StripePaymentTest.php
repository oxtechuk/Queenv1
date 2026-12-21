<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Size;
use App\Services\Payments\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StripePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payments.test_mode' => false,
            'services.stripe.secret_key' => 'sk_test_123',
            'services.stripe.webhook_secret' => 'whsec_test',
            'services.currency_code' => 'AED',
            'services.frontend_url' => 'https://shop.example.com',
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function stripePaymentMethods(): array
    {
        return ['card' => ['card'], 'apple pay' => ['apple'], 'google pay' => ['google']];
    }

    #[DataProvider('stripePaymentMethods')]
    public function test_order_redirects_to_stripe_checkout_for_the_order_total(string $method): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1'])]);
        $color = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414']);
        $size = Size::query()->create(['label' => 'M']);
        $product = Product::query()->create(['code' => 'T1', 'slug' => 't1', 'name_ar' => 'عباية', 'price' => 465]);
        $product->variants()->create(['color_id' => $color->id, 'size_id' => $size->id, 'sku' => 'T1-B-M', 'stock' => 5]);

        $response = $this->postJson('/api/orders', [
            'customer' => ['name' => 'مريم', 'phone' => '0501234567', 'city' => 'دبي', 'address' => 'جميرا', 'payment' => $method],
            'items' => [['id' => $product->id, 'color' => 'black', 'size' => 'M', 'qty' => 1]],
        ])
            ->assertCreated()
            ->assertJsonPath('paymentUrl', 'https://checkout.stripe.com/c/pay/cs_test_1');

        $number = $response->json('id');
        $totalInFils = (int) round($response->json('total') * 100);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
            && $request->hasHeader('Authorization', 'Bearer sk_test_123')
            && $request['line_items'][0]['price_data']['unit_amount'] === $totalInFils
            && $request['line_items'][0]['price_data']['currency'] === 'aed'
            && $request['metadata']['order_number'] === $number
            && $request['success_url'] === "https://shop.example.com/checkout?order={$number}&status=success");
        $this->assertDatabaseHas('payments', ['gateway' => $method, 'gateway_ref' => 'cs_test_1', 'status' => 'initiated']);
    }

    public function test_stripe_without_secret_key_does_not_call_the_api(): void
    {
        config(['services.stripe.secret_key' => null]);
        Http::fake();

        $session = app(StripeGateway::class)->createSession(Order::factory()->create());

        $this->assertNull($session['paymentUrl']);
        Http::assertNothingSent();
    }

    public function test_signed_checkout_completed_webhook_marks_the_order_paid(): void
    {
        $order = Order::factory()->create();

        $this->postStripeWebhook($this->checkoutCompletedEvent($order), 'whsec_test')
            ->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_stripe_retries_with_allowed_card_payment_method_when_dynamic_methods_unavailable(): void
    {
        Http::fakeSequence('api.stripe.com/v1/checkout/sessions')
            ->push([
                'error' => [
                    'message' => 'No valid payment method types for this Checkout Session.',
                    'type' => 'invalid_request_error',
                ],
            ], 400)
            ->push([
                'id' => 'cs_live_fallback_1',
                'url' => 'https://checkout.stripe.com/g/pay/cs_live_fallback_1',
            ], 200);

        $order = Order::factory()->create(['total' => 500]);
        $session = app(StripeGateway::class)->createSession($order);

        $this->assertSame('https://checkout.stripe.com/g/pay/cs_live_fallback_1', $session['paymentUrl']);
        $this->assertSame('cs_live_fallback_1', $session['gatewayRef']);

        Http::assertSentCount(2);
        $recorded = Http::recorded();
        $this->assertArrayNotHasKey('allowed_payment_method_types', $recorded[0][0]->data());
        $this->assertSame(['card'], $recorded[1][0]->data()['allowed_payment_method_types']);
    }

    public function test_signed_payment_intent_succeeded_webhook_marks_the_order_paid(): void
    {
        $order = Order::factory()->create();

        $this->postStripeWebhook([
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => [
                'id' => 'pi_live_1',
                'status' => 'succeeded',
                'metadata' => ['order_number' => $order->number],
            ]],
        ], 'whsec_test')
            ->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_webhook_with_a_wrong_signature_is_rejected(): void
    {
        $order = Order::factory()->create();

        $this->postStripeWebhook($this->checkoutCompletedEvent($order), 'whsec_forged')
            ->assertForbidden();

        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_order_status_confirms_a_paid_stripe_session_without_the_webhook(): void
    {
        $order = Order::factory()->create();
        Payment::query()->create(['order_id' => $order->id, 'gateway' => 'card', 'gateway_ref' => 'cs_test_9', 'amount' => $order->total, 'status' => 'initiated']);
        Http::fake(['api.stripe.com/v1/checkout/sessions/cs_test_9' => Http::response([
            'id' => 'cs_test_9',
            'payment_status' => 'paid',
            'metadata' => ['order_number' => $order->number],
        ])]);

        $this->getJson("/api/orders/{$order->number}/status")
            ->assertOk()
            ->assertJsonPath('paymentStatus', 'paid')
            ->assertJsonPath('status', 'confirmed');
    }

    public function test_order_status_leaves_an_unpaid_stripe_session_pending(): void
    {
        $order = Order::factory()->create();
        Payment::query()->create(['order_id' => $order->id, 'gateway' => 'card', 'gateway_ref' => 'cs_test_9', 'amount' => $order->total, 'status' => 'initiated']);
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_test_9', 'payment_status' => 'unpaid', 'metadata' => ['order_number' => $order->number]])]);

        $this->getJson("/api/orders/{$order->number}/status")
            ->assertOk()
            ->assertJsonPath('paymentStatus', 'pending');
    }

    public function test_express_order_creates_payment_intent_and_confirms_on_status_sync(): void
    {
        config(['services.stripe.publishable_key' => 'pk_test_123']);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('stripePublishableKey', 'pk_test_123');

        Http::fake([
            'api.stripe.com/v1/payment_intents' => Http::response([
                'id' => 'pi_test_1',
                'client_secret' => 'pi_test_1_secret_abc',
                'status' => 'requires_payment_method',
            ]),
        ]);

        $color = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414']);
        $size = Size::query()->create(['label' => '54']);
        $product = Product::query()->create(['code' => 'T-EXP', 'slug' => 't-exp', 'name_ar' => 'عباية', 'price' => 465]);
        $product->variants()->create(['color_id' => $color->id, 'size_id' => $size->id, 'sku' => 'T-EXP-B-54', 'stock' => 5]);

        $res = $this->postJson('/api/orders', [
            'customer' => ['name' => 'مريم', 'phone' => '0501234567', 'city' => 'دبي', 'address' => 'جميرا', 'payment' => 'apple'],
            'items' => [['id' => $product->id, 'color' => 'black', 'size' => '54', 'qty' => 1]],
            'express' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('clientSecret', 'pi_test_1_secret_abc')
            ->assertJsonPath('paymentUrl', null);

        $number = $res->json('id');
        $this->assertDatabaseHas('payments', ['gateway' => 'apple', 'gateway_ref' => 'pi_test_1', 'status' => 'initiated']);

        Http::fake([
            'api.stripe.com/v1/payment_intents/pi_test_1' => Http::response([
                'id' => 'pi_test_1',
                'status' => 'succeeded',
                'metadata' => ['order_number' => $number],
            ]),
        ]);

        $this->getJson("/api/orders/{$number}/status")
            ->assertOk()
            ->assertJsonPath('paymentStatus', 'paid')
            ->assertJsonPath('status', 'confirmed');
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutCompletedEvent(Order $order): array
    {
        return [
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => 'cs_test_1',
                'payment_status' => 'paid',
                'metadata' => ['order_number' => $order->number],
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function postStripeWebhook(array $event, string $signingSecret): TestResponse
    {
        $body = json_encode($event);
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$body}", $signingSecret);

        return $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $body);
    }
}
