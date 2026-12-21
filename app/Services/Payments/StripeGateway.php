<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Card, Apple Pay and Google Pay payments through Stripe Checkout.
 *
 * The session sets no `payment_method_types`, so Checkout offers every method switched on
 * under Settings → Payment methods in the Stripe dashboard; Apple Pay and Google Pay show
 * there on devices and browsers that support them. Test mode needs only `sk_test_...` keys;
 * switching to live is a matter of replacing them with `sk_live_...` keys.
 */
class StripeGateway implements ConfirmsPaymentOnReturn, PaymentGateway
{
    protected const API_URL = 'https://api.stripe.com/v1';

    /**
     * Seconds a webhook signature stays valid, as recommended by Stripe.
     */
    protected const SIGNATURE_TOLERANCE = 300;

    public function createSession(Order $order): array
    {
        $secret = config('services.stripe.secret_key');
        if (! $secret) {
            return [
                'paymentUrl' => null,
                'gatewayRef' => null,
                'payload' => ['unconfigured' => true],
                'error' => 'بوابة الدفع بالبطاقة غير مفعّلة: يرجى إضافة STRIPE_SECRET_KEY في ملف .env.',
            ];
        }

        $frontend = rtrim((string) config('services.frontend_url'), '/');
        $returnUrl = "{$frontend}/checkout?order={$order->number}";

        $payload = array_filter([
            'mode' => 'payment',
            'client_reference_id' => $order->number,
            'customer_email' => $order->email ?: null,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower((string) config('services.currency_code', 'AED')),
                    'unit_amount' => (int) round($order->total * 100),
                    'product_data' => ['name' => "Queen Souhaila — Order {$order->number}"],
                ],
            ]],
            'metadata' => ['order_number' => $order->number],
            'payment_intent_data' => ['metadata' => ['order_number' => $order->number]],
            'success_url' => "{$returnUrl}&status=success",
            'cancel_url' => "{$returnUrl}&status=cancel",
        ], fn ($value): bool => $value !== null);

        $response = Http::asForm()
            ->withToken($secret)
            ->post(self::API_URL.'/checkout/sessions', $payload);

        $data = $response->json() ?? [];

        if (! isset($data['url']) && str_contains((string) ($data['error']['message'] ?? ''), 'payment method types')) {
            $response = Http::asForm()
                ->withToken($secret)
                ->post(self::API_URL.'/checkout/sessions', [
                    ...$payload,
                    'allowed_payment_method_types' => ['card'],
                ]);
            $data = $response->json() ?? [];
        }

        return [
            'paymentUrl' => $data['url'] ?? null,
            'gatewayRef' => $data['id'] ?? null,
            'payload' => $data,
            'error' => isset($data['url']) ? null : ($data['error']['message'] ?? 'تعذر إنشاء جلسة الدفع عبر Stripe.'),
        ];
    }

    /**
     * Create a PaymentIntent for in-page Express Checkout (Apple Pay / Google Pay).
     *
     * @return array{clientSecret: ?string, gatewayRef: ?string, payload: array<string, mixed>, error: ?string}
     */
    public function createPaymentIntent(Order $order): array
    {
        $secret = config('services.stripe.secret_key');
        if (! $secret) {
            return [
                'clientSecret' => null,
                'gatewayRef' => null,
                'payload' => ['unconfigured' => true],
                'error' => 'بوابة الدفع بالبطاقة غير مفعّلة: يرجى إضافة STRIPE_SECRET_KEY في ملف .env.',
            ];
        }

        $response = Http::asForm()
            ->withToken($secret)
            ->post(self::API_URL.'/payment_intents', array_filter([
                'amount' => (int) round($order->total * 100),
                'currency' => strtolower((string) config('services.currency_code', 'AED')),
                'automatic_payment_methods' => ['enabled' => 'true'],
                'description' => "Queen Souhaila — Order {$order->number}",
                'receipt_email' => $order->email ?: null,
                'metadata' => ['order_number' => $order->number],
            ], fn ($value): bool => $value !== null));

        $data = $response->json() ?? [];

        return [
            'clientSecret' => $data['client_secret'] ?? null,
            'gatewayRef' => $data['id'] ?? null,
            'payload' => $data,
            'error' => isset($data['client_secret']) ? null : ($data['error']['message'] ?? 'تعذر تهيئة الدفع السريع عبر Stripe.'),
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        $payload = $request->json()->all();
        $verified = $this->hasValidSignature($request->getContent(), (string) $request->header('Stripe-Signature'));
        $type = $payload['type'] ?? null;
        $object = is_array($payload['data']['object'] ?? null) ? $payload['data']['object'] : [];

        if (in_array($type, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
            'checkout.session.async_payment_failed',
        ], true)) {
            $result = $this->sessionResult($object);
        } elseif (in_array($type, ['payment_intent.succeeded', 'payment_intent.payment_failed'], true)) {
            $result = [
                'orderNumber' => $object['metadata']['order_number'] ?? null,
                'gatewayRef' => $object['id'] ?? null,
                'paid' => $type === 'payment_intent.succeeded' && ($object['status'] ?? null) === 'succeeded',
            ];
        } else {
            $result = $this->sessionResult([]);
        }

        return [
            'verified' => $verified,
            ...$result,
            'payload' => $payload,
        ];
    }

    public function fetchResult(Order $order): ?array
    {
        $gatewayRef = Payment::query()
            ->where('order_id', $order->id)
            ->where(function ($q): void {
                $q->where('gateway_ref', 'like', 'cs_%')
                    ->orWhere('gateway_ref', 'like', 'pi_%');
            })
            ->latest('id')
            ->value('gateway_ref');

        if (! $gatewayRef) {
            return null;
        }

        if (str_starts_with($gatewayRef, 'pi_')) {
            return $this->fetchPaymentIntent($gatewayRef);
        }

        return $this->fetchSession($gatewayRef);
    }

    /**
     * Ask Stripe for a PaymentIntent's current state.
     *
     * @return array{orderNumber: ?string, gatewayRef: ?string, paid: bool, payload: array}|null
     */
    public function fetchPaymentIntent(string $paymentIntentId): ?array
    {
        $secret = config('services.stripe.secret_key');
        if (! $secret) {
            return null;
        }

        $response = Http::withToken($secret)->get(self::API_URL.'/payment_intents/'.rawurlencode($paymentIntentId));
        if (! $response->successful()) {
            return null;
        }

        $pi = $response->json() ?? [];

        return [
            'orderNumber' => $pi['metadata']['order_number'] ?? null,
            'gatewayRef' => $pi['id'] ?? null,
            'paid' => ($pi['status'] ?? null) === 'succeeded',
            'payload' => $pi,
        ];
    }

    /**
     * Ask Stripe for a Checkout Session's current state.
     *
     * @return array{orderNumber: ?string, gatewayRef: ?string, paid: bool, payload: array}|null
     */
    public function fetchSession(string $sessionId): ?array
    {
        $secret = config('services.stripe.secret_key');
        if (! $secret) {
            return null;
        }

        $response = Http::withToken($secret)->get(self::API_URL.'/checkout/sessions/'.rawurlencode($sessionId));
        if (! $response->successful()) {
            return null;
        }

        return [...$this->sessionResult($response->json() ?? []), 'payload' => $response->json() ?? []];
    }

    /**
     * @param  array<string, mixed>  $session
     * @return array{orderNumber: ?string, gatewayRef: ?string, paid: bool}
     */
    protected function sessionResult(array $session): array
    {
        return [
            'orderNumber' => $session['metadata']['order_number'] ?? $session['client_reference_id'] ?? null,
            'gatewayRef' => $session['id'] ?? null,
            'paid' => ($session['payment_status'] ?? null) === 'paid',
        ];
    }

    /**
     * Checks the `Stripe-Signature` header: an HMAC-SHA256 of "{timestamp}.{raw body}"
     * signed with the endpoint's webhook secret.
     */
    protected function hasValidSignature(string $body, string $header): bool
    {
        $secret = config('services.stripe.webhook_secret');
        if (! $secret || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (! ctype_digit((string) $timestamp) || abs(time() - (int) $timestamp) > self::SIGNATURE_TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$body}", $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
