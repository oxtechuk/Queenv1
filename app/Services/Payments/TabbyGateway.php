<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TabbyGateway implements PaymentGateway
{
    public function createSession(Order $order): array
    {
        $secret = config('services.tabby.secret_key');
        $merchant = config('services.tabby.merchant_code');
        if (! $secret || ! $merchant) {
            return ['paymentUrl' => null, 'gatewayRef' => null, 'payload' => ['unconfigured' => true]];
        }

        $order->loadMissing('items');
        $frontend = rtrim(config('services.frontend_url'), '/');
        $response = Http::withToken($secret)
            ->post('https://api.tabby.ai/api/v2/checkout', [
                'payment' => [
                    'amount' => number_format($order->total, 2, '.', ''),
                    'currency' => config('services.currency_code'),
                    'buyer' => [
                        'phone' => $order->phone,
                        'email' => $order->email ?? 'orders@queensouhaila.com',
                        'name' => $order->customer_name,
                    ],
                    'shipping_address' => [
                        'city' => $order->city_name ?: 'دبي',
                        'address' => $order->address,
                        'zip' => '00000',
                    ],
                    'order' => [
                        'reference_id' => $order->number,
                        'items' => $order->items->map(fn ($item): array => [
                            'title' => $item->name,
                            'quantity' => $item->qty,
                            'unit_price' => number_format($item->unit_price, 2, '.', ''),
                            'category' => 'Abayas',
                        ])->all(),
                    ],
                ],
                'lang' => 'ar',
                'merchant_code' => $merchant,
                'merchant_urls' => [
                    'success' => "{$frontend}/checkout?order={$order->number}&status=success",
                    'cancel' => "{$frontend}/checkout?order={$order->number}&status=cancel",
                    'failure' => "{$frontend}/checkout?order={$order->number}&status=failure",
                ],
            ]);

        $data = $response->json() ?? [];
        $url = $data['configuration']['available_products']['installments'][0]['web_url'] ?? null;

        return [
            'paymentUrl' => $url,
            'gatewayRef' => $data['id'] ?? null,
            'payload' => $data,
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        $payload = $request->all();

        return [
            'verified' => true,
            'orderNumber' => $payload['order']['reference_id'] ?? null,
            'gatewayRef' => $payload['id'] ?? null,
            'paid' => in_array(strtoupper((string) ($payload['status'] ?? '')), ['AUTHORIZED', 'CLOSED'], true),
            'payload' => $payload,
        ];
    }
}
