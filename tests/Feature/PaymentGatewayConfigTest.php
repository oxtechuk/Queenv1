<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\Size;
use App\Services\Payments\MoyasarGateway;
use App\Services\Payments\PaymentService;
use App\Services\Payments\TamaraGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Gateways must read credentials through config() so they keep working once
 * production runs `php artisan optimize` (env() is null after config:cache).
 */
class PaymentGatewayConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_moyasar_uses_configured_credentials_and_frontend_url(): void
    {
        config([
            'services.moyasar.secret_key' => 'sk_test_123',
            'services.frontend_url' => 'https://shop.example.com/',
        ]);
        Http::fake(['api.moyasar.com/*' => Http::response(['id' => 'inv_1', 'url' => 'https://pay.example/inv_1'])]);

        $order = Order::factory()->create(['total' => 250]);
        $session = app(MoyasarGateway::class)->createSession($order);

        $this->assertSame('https://pay.example/inv_1', $session['paymentUrl']);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_123:'))
            && $request['callback_url'] === "https://shop.example.com/checkout?order={$order->number}"
            && $request['amount'] === 25000);
    }

    public function test_moyasar_without_credentials_does_not_call_the_api(): void
    {
        config(['services.moyasar.secret_key' => null]);
        Http::fake();

        $session = app(MoyasarGateway::class)->createSession(Order::factory()->create());

        $this->assertNull($session['paymentUrl']);
        Http::assertNothingSent();
    }

    public function test_tamara_uses_uae_country_and_locale_for_aed(): void
    {
        config([
            'services.tamara.api_token' => 'tamara_test_token',
            'services.tamara.api_url' => 'https://api-sandbox.tamara.co',
            'services.currency_code' => 'AED',
            'services.frontend_url' => 'http://127.0.0.1:8000',
        ]);
        Http::fake(['api-sandbox.tamara.co/*' => Http::response(['order_id' => 'tam_1', 'checkout_url' => 'https://checkout.tamara.co/1'])]);

        $order = Order::factory()->create(['total' => 110, 'shipping' => 20, 'discount' => 10, 'coupon_code' => 'QUEEN10']);
        $session = app(TamaraGateway::class)->createSession($order);

        $this->assertSame('https://checkout.tamara.co/1', $session['paymentUrl']);
        Http::assertSent(fn (Request $request): bool => $request['country_code'] === 'AE'
            && $request['locale'] === 'ar_AE'
            && $request['total_amount']['currency'] === 'AED');
    }

    public function test_tabby_and_tamara_work_in_sandbox_test_mode(): void
    {
        config([
            'services.payments.test_mode' => true,
            'services.tabby.secret_key' => null,
            'services.tamara.api_token' => null,
            'services.stripe.secret_key' => null,
            'services.frontend_url' => 'http://127.0.0.1:8000',
        ]);

        foreach (['tabby', 'tamara', 'card'] as $method) {
            $product = Product::query()->create(['code' => 'P-'.$method, 'slug' => 'p-'.$method, 'name_ar' => 'عباية', 'price' => 100]);
            $order = Order::factory()->create([
                'payment_method' => $method,
                'payment_status' => 'pending',
                'status' => 'pending',
                'subtotal' => 100,
                'discount' => 10,
                'shipping' => 20,
                'total' => 110,
                'currency' => 'د.إ',
            ]);
            $order->items()->create([
                'product_id' => $product->id,
                'name' => $product->name_ar,
                'code' => $product->code,
                'color_name' => 'أسود',
                'size' => '54',
                'unit_price' => 100,
                'qty' => 1,
                'line_total' => 100,
            ]);

            $session = app(PaymentService::class)->initiate($order);

            $this->assertNotNull($session['paymentUrl']);
            $this->get($session['paymentUrl'])->assertOk()->assertSee($order->number);

            $completeUrl = URL::temporarySignedRoute(
                'payments.sandbox.complete',
                now()->addHour(),
                ['gateway' => $method, 'order' => $order->number, 'ref' => $session['gatewayRef']]
            );

            $this->post($completeUrl, ['action' => 'approve'])
                ->assertRedirect("http://127.0.0.1:8000/checkout?order={$order->number}&status=success");

            $order->refresh();
            $this->assertSame('paid', $order->payment_status);
            $this->assertSame('confirmed', $order->status);
            $this->assertSame(1, $product->fresh()->sales_count);

            $this->getJson("/api/orders/{$order->number}/status")
                ->assertOk()
                ->assertJsonPath('paymentStatus', 'paid')
                ->assertJsonPath('status', 'confirmed');
        }
    }

    public function test_tabby_redirects_to_official_checkout_url_when_configured(): void
    {
        config([
            'services.payments.test_mode' => false,
            'services.tabby.secret_key' => 'sk_test_tabby_123',
            'services.tabby.merchant_code' => 'QS_AE',
            'services.currency_code' => 'AED',
            'services.frontend_url' => 'http://127.0.0.1:8000',
        ]);
        Http::fake([
            'api.tabby.ai/*' => Http::response([
                'id' => 'tabby_sess_1',
                'configuration' => [
                    'available_products' => [
                        'installments' => [
                            ['web_url' => 'https://checkout.tabby.ai/sessions/tabby_sess_1'],
                        ],
                    ],
                ],
            ]),
        ]);

        $color = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414']);
        $size = Size::query()->create(['label' => '54']);
        $product = Product::query()->create(['code' => 'T1', 'slug' => 't1', 'name_ar' => 'عباية', 'price' => 100]);
        $product->variants()->create(['color_id' => $color->id, 'size_id' => $size->id, 'sku' => 'T1-B-54', 'stock' => 5]);

        $this->postJson('/api/orders', [
            'customer' => ['name' => 'مريم', 'phone' => '0501234567', 'city' => 'دبي', 'address' => 'جميرا', 'payment' => 'tabby'],
            'items' => [['id' => $product->id, 'color' => 'black', 'size' => '54', 'qty' => 1]],
        ])
            ->assertCreated()
            ->assertJsonPath('paymentUrl', 'https://checkout.tabby.ai/sessions/tabby_sess_1');
    }

    public function test_unconfigured_gateway_without_test_mode_returns_422_and_rolls_back_order(): void
    {
        config([
            'services.payments.test_mode' => false,
            'services.tabby.secret_key' => null,
            'services.tabby.merchant_code' => null,
        ]);

        $color = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414']);
        $size = Size::query()->create(['label' => '54']);
        $product = Product::query()->create(['code' => 'T2', 'slug' => 't2', 'name_ar' => 'عباية', 'price' => 100]);
        $variant = $product->variants()->create(['color_id' => $color->id, 'size_id' => $size->id, 'sku' => 'T2-B-54', 'stock' => 5]);

        $this->postJson('/api/orders', [
            'customer' => ['name' => 'مريم', 'phone' => '0501234567', 'city' => 'دبي', 'address' => 'جميرا', 'payment' => 'tabby'],
            'items' => [['id' => $product->id, 'color' => 'black', 'size' => '54', 'qty' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('customer.payment');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $variant->fresh()->stock);
    }
}
