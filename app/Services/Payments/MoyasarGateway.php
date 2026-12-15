<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MoyasarGateway implements PaymentGateway
{
    public function createSession(Order $order): array
    {
        $secret = config('services.moyasar.secret_key');
        if (! $secret) {
            return [
                'paymentUrl' => null,
                'gatewayRef' => null,
                'payload' => ['unconfigured' => true],
                'error' => 'بوابة الدفع بالبطاقة غير مفعّلة: يرجى إضافة MOYASAR_SECRET_KEY في ملف .env.',
            ];
        }

        $frontend = rtrim(config('services.frontend_url'), '/');
        $response = Http::withBasicAuth($secret, '')
            ->post('https://api.moyasar.com/v1/invoices', [
                'amount' => (int) round($order->total * 100),
                'currency' => config('services.currency_code'),
                'description' => "Order {$order->number}",
                'callback_url' => "{$frontend}/checkout?order={$order->number}",
                'metadata' => ['order_number' => $order->number],
            ]);

        $data = $response->json() ?? [];

        return [
            'paymentUrl' => $data['url'] ?? null,
            'gatewayRef' => $data['id'] ?? null,
            'payload' => $data,
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        $payload = $request->all();
        $secret = config('services.moyasar.webhook_secret');
        $token = $payload['secret_token'] ?? $request->header('X-Moyasar-Signature');
        $verified = ! $secret || ($token && hash_equals($secret, (string) $token));

        $data = $payload['data'] ?? $payload;

        return [
            'verified' => $verified,
            'orderNumber' => $data['metadata']['order_number'] ?? null,
            'gatewayRef' => $data['id'] ?? null,
            'paid' => ($data['status'] ?? '') === 'paid',
            'payload' => $payload,
        ];
    }
}
