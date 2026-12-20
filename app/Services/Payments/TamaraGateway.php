<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TamaraGateway implements ConfirmsPaymentOnReturn, PaymentGateway
{
    public function createSession(Order $order): array
    {
        $token = config('services.tamara.api_token');
        if (! $token) {
            return [
                'paymentUrl' => null,
                'gatewayRef' => null,
                'payload' => ['unconfigured' => true],
                'error' => 'بوابة تمارا غير مفعّلة: يرجى إضافة TAMARA_API_TOKEN في ملف .env.',
            ];
        }

        $order->loadMissing('items');
        $baseUrl = rtrim(config('services.tamara.api_url'), '/');
        $frontend = rtrim(config('services.frontend_url'), '/');
        $currency = strtoupper((string) config('services.currency_code', 'AED'));
        $countryCode = $currency === 'SAR' ? 'SA' : 'AE';
        $phone = preg_replace('/\s+/', '', (string) $order->phone);
        if ($countryCode === 'AE' && preg_match('/^05\d{8}$/', $phone)) {
            $phone = '+971'.substr($phone, 1);
        }

        $response = Http::withToken($token)
            ->post("{$baseUrl}/checkout", [
                'order_reference_id' => $order->number,
                'total_amount' => ['amount' => (float) $order->total, 'currency' => $currency],
                'shipping_amount' => ['amount' => (float) $order->shipping, 'currency' => $currency],
                'tax_amount' => ['amount' => 0, 'currency' => $currency],
                'discount' => ['name' => $order->coupon_code ?: 'Discount', 'amount' => ['amount' => (float) $order->discount, 'currency' => $currency]],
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
                    'unit_price' => ['amount' => (float) $item->unit_price, 'currency' => $currency],
                    'discount_amount' => ['amount' => 0, 'currency' => $currency],
                    'tax_amount' => ['amount' => 0, 'currency' => $currency],
                    'total_amount' => ['amount' => (float) $item->line_total, 'currency' => $currency],
                ])->all(),
                'consumer' => [
                    'first_name' => $order->customer_name,
                    'last_name' => $order->customer_name,
                    'phone_number' => $phone,
                    'email' => $order->email ?: 'orders@queensouhaila.com',
                ],
                'shipping_address' => [
                    'first_name' => $order->customer_name,
                    'last_name' => $order->customer_name,
                    'line1' => $order->address,
                    'city' => $order->city_name ?: 'دبي',
                    'country_code' => $countryCode,
                    'phone_number' => $phone,
                ],
                'merchant_url' => [
                    'success' => "{$frontend}/checkout?order={$order->number}&status=success",
                    'failure' => "{$frontend}/checkout?order={$order->number}&status=failure",
                    'cancel' => "{$frontend}/checkout?order={$order->number}&status=cancel",
                    'notification' => url('/api/webhooks/tamara'),
                ],
            ]);

        $data = $response->json() ?? [];
        $url = $data['checkout_url'] ?? null;

        if (! $url) {
            Log::warning('Tamara checkout was rejected.', ['order' => $order->number, 'status' => $response->status(), 'response' => $data]);
        }

        return [
            'paymentUrl' => $url,
            'gatewayRef' => $data['order_id'] ?? null,
            'payload' => $data,
            'error' => $url ? null : $this->errorMessage($data),
        ];
    }

    /**
     * A notification only counts once its `tamaraToken` (a JWT signed with the notification
     * key) checks out. An approved order is then authorised with Tamara, which is what makes
     * Tamara keep it and pay it out; until that succeeds the order is not marked paid.
     */
    public function verifyWebhook(Request $request): array
    {
        $payload = $request->all();
        $token = $request->query('tamaraToken') ?: $request->bearerToken();
        $verified = $this->hasValidToken((string) $token);
        $event = $payload['event_type'] ?? '';
        $orderId = $payload['order_id'] ?? null;

        $paid = match (true) {
            ! $verified || ! $orderId => false,
            $event === 'order_approved' => $this->authorise((string) $orderId),
            default => in_array($event, ['order_authorised', 'order_captured'], true),
        };

        return [
            'verified' => $verified,
            'orderNumber' => $payload['order_reference_id'] ?? null,
            'gatewayRef' => $orderId,
            'paid' => $paid,
            'payload' => $payload,
        ];
    }

    public function fetchResult(Order $order): ?array
    {
        $token = config('services.tamara.api_token');
        if (! $token) {
            return null;
        }

        $response = Http::withToken($token)
            ->get(rtrim(config('services.tamara.api_url'), '/').'/merchants/orders/reference-id/'.rawurlencode($order->number));
        if (! $response->successful()) {
            return null;
        }

        $data = $response->json() ?? [];
        $status = strtolower((string) ($data['status'] ?? ''));
        $orderId = $data['order_id'] ?? null;

        $paid = match (true) {
            $status === 'approved' && $orderId !== null => $this->authorise((string) $orderId),
            default => in_array($status, ['authorised', 'partially_captured', 'fully_captured'], true),
        };

        return [
            'orderNumber' => $data['order_reference_id'] ?? null,
            'gatewayRef' => $orderId,
            'paid' => $paid,
            'payload' => $data,
        ];
    }

    /**
     * Tell Tamara the store accepts an approved order. An order that is already authorised
     * counts as success, so a repeated notification does no harm.
     */
    protected function authorise(string $orderId): bool
    {
        $token = config('services.tamara.api_token');
        if (! $token) {
            return false;
        }

        $response = Http::withToken($token)
            ->post(rtrim(config('services.tamara.api_url'), '/').'/orders/'.rawurlencode($orderId).'/authorise');

        $status = strtolower((string) ($response->json('status') ?? ''));
        if ($response->successful() || in_array($status, ['authorised', 'fully_captured'], true)) {
            return true;
        }

        Log::warning('Tamara authorise failed.', ['order_id' => $orderId, 'status' => $response->status(), 'response' => $response->json()]);

        return false;
    }

    /**
     * Checks a Tamara notification token: a JWT signed with HS256 using the notification key.
     */
    protected function hasValidToken(string $token): bool
    {
        $secret = (string) config('services.tamara.notification_token');
        $parts = explode('.', $token);
        if ($secret === '' || count($parts) !== 3) {
            return false;
        }

        [$header, $body, $signature] = $parts;
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "{$header}.{$body}", $secret, true)), '+/', '-_'), '=');
        if (! hash_equals($expected, $signature)) {
            return false;
        }

        $claims = json_decode((string) base64_decode(strtr($body, '-_', '+/')), true);

        return ! isset($claims['exp']) || (int) $claims['exp'] >= time();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function errorMessage(array $data): string
    {
        $details = collect($data['errors'] ?? [])
            ->map(fn ($error): string => is_array($error) ? (string) ($error['error_code'] ?? $error['message'] ?? '') : (string) $error)
            ->filter()
            ->implode('، ');

        $message = $data['message'] ?? 'تعذر إنشاء جلسة الدفع عبر تمارا.';

        return $details !== '' ? "{$message} ({$details})" : $message;
    }
}
