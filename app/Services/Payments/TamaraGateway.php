<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TamaraGateway implements PaymentGateway
{
    public function createSession(Order $order): array
    {
        $token = config('services.tamara.api_token');
        if (! $token) {
            return ['paymentUrl' => null, 'gatewayRef' => null, 'payload' => ['unconfigured' => true]];
        }

        $order->loadMissing('items');
        $baseUrl = rtrim(config('services.tamara.api_url'), '/');
        $frontend = rtrim(config('services.frontend_url'), '/');
        $currency = strtoupper((string) config('services.currency_code', 'AED'));
        $countryCode = $currency === 'SAR' ? 'SA' : 'AE';

        $response = Http::withToken($token)
            ->post("{$baseUrl}/checkout", [
                'order_reference_id' => $order->number,
                'total_amount' => ['amount' => $order->total, 'currency' => $currency],
                'shipping_amount' => ['amount' => $order->shipping, 'currency' => $currency],
                'discount' => ['name' => $order->coupon_code ?: 'Discount', 'amount' => ['amount' => $order->discount, 'currency' => $currency]],
                'country_code' => $countryCode,
                'payment_type' => 'PAY_BY_INSTALMENTS',
                'instalments' => 4,
                'locale' => "ar_{$countryCode}",
                'description' => "Order {$order->number}",
                'items' => $order->items->map(fn ($item): array => [
                    'reference_id' => (string) $item->product_id,
                    'type' => 'Physical',
                    'name' => $item->name,
                    'sku' => $item->code,
                    'quantity' => $item->qty,
                    'unit_price' => ['amount' => $item->unit_price, 'currency' => $currency],
                    'total_amount' => ['amount' => $item->line_total, 'currency' => $currency],
                ])->all(),
                'consumer' => [
                    'first_name' => $order->customer_name,
                    'last_name' => $order->customer_name,
                    'phone_number' => $order->phone,
                    'email' => $order->email ?? 'orders@queensouhaila.com',
                ],
                'shipping_address' => [
                    'first_name' => $order->customer_name,
                    'last_name' => $order->customer_name,
                    'line1' => $order->address,
                    'city' => $order->city_name ?: 'دبي',
                    'country_code' => $countryCode,
                    'phone_number' => $order->phone,
                ],
                'merchant_url' => [
                    'success' => "{$frontend}/checkout?order={$order->number}&status=success",
                    'failure' => "{$frontend}/checkout?order={$order->number}&status=failure",
                    'cancel' => "{$frontend}/checkout?order={$order->number}&status=cancel",
                    'notification' => url('/api/webhooks/tamara'),
                ],
            ]);

        $data = $response->json() ?? [];

        return [
            'paymentUrl' => $data['checkout_url'] ?? null,
            'gatewayRef' => $data['order_id'] ?? null,
            'payload' => $data,
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        $payload = $request->all();
        $secret = config('services.tamara.notification_token');
        $headerToken = $request->bearerToken() ?? $request->query('tamaraToken');
        $verified = ! $secret || ($headerToken && hash_equals($secret, (string) $headerToken));

        return [
            'verified' => $verified,
            'orderNumber' => $payload['order_reference_id'] ?? null,
            'gatewayRef' => $payload['order_id'] ?? null,
            'paid' => in_array($payload['event_type'] ?? '', ['order_approved', 'order_authorised', 'order_captured'], true),
            'payload' => $payload,
        ];
    }
}
