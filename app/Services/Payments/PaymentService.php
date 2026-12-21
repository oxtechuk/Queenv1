<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PaymentService
{
    public function gatewayFor(string $method): ?PaymentGateway
    {
        return match ($method) {
            'card', 'apple', 'google', 'stripe' => app(StripeGateway::class),
            'moyasar' => app(MoyasarGateway::class),
            'tabby' => app(TabbyGateway::class),
            'tamara' => app(TamaraGateway::class),
            default => null,
        };
    }

    public function initiate(Order $order, bool $express = false): array
    {
        $gateway = $this->gatewayFor($order->payment_method);
        if (! $gateway) {
            return ['paymentUrl' => null, 'clientSecret' => null, 'gatewayRef' => null];
        }

        if ($express && $gateway instanceof StripeGateway) {
            $intent = $gateway->createPaymentIntent($order);

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $order->payment_method,
                'gateway_ref' => $intent['gatewayRef'],
                'amount' => $order->total,
                'status' => $intent['clientSecret'] ? 'initiated' : 'pending_config',
                'payload' => $intent['payload'],
            ]);

            return [
                'paymentUrl' => null,
                'clientSecret' => $intent['clientSecret'],
                'gatewayRef' => $intent['gatewayRef'],
                'error' => $intent['error'] ?? null,
            ];
        }

        $session = $gateway->createSession($order);

        if ($session['paymentUrl'] === null && config('services.payments.test_mode')) {
            $ref = 'TEST-'.strtoupper($order->payment_method).'-'.Str::upper(Str::random(10));
            $session = [
                'paymentUrl' => URL::temporarySignedRoute(
                    'payments.sandbox.show',
                    now()->addHours(2),
                    ['gateway' => $order->payment_method, 'order' => $order->number, 'ref' => $ref]
                ),
                'gatewayRef' => $ref,
                'payload' => ['test_mode' => true, 'gateway' => $order->payment_method, 'ref' => $ref],
            ];
        }

        Payment::create([
            'order_id' => $order->id,
            'gateway' => $order->payment_method,
            'gateway_ref' => $session['gatewayRef'],
            'amount' => $order->total,
            'status' => $session['paymentUrl'] ? 'initiated' : 'pending_config',
            'payload' => $session['payload'],
        ]);

        return [
            'paymentUrl' => $session['paymentUrl'],
            'clientSecret' => null,
            'gatewayRef' => $session['gatewayRef'],
            'error' => $session['error'] ?? null,
        ];
    }

    public function handleWebhook(string $gatewayName, Request $request): array
    {
        $gateway = $this->gatewayFor($gatewayName);
        if (! $gateway) {
            return ['ok' => false, 'status' => 400];
        }

        $result = $gateway->verifyWebhook($request);
        if (! $result['verified']) {
            return ['ok' => false, 'status' => 403];
        }

        if ($result['orderNumber']) {
            $this->recordResult($gatewayName, $result);
        }

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Confirm an unpaid order straight from its gateway (Stripe, Tamara), for when the
     * customer is back from checkout before (or without) the webhook reaching the store.
     */
    public function syncWithGateway(Order $order): void
    {
        if ($order->payment_status === 'paid') {
            return;
        }

        $gateway = $this->gatewayFor($order->payment_method);
        if (! $gateway instanceof ConfirmsPaymentOnReturn) {
            return;
        }

        $result = $gateway->fetchResult($order);

        if ($result && $result['paid'] && $result['orderNumber'] === $order->number) {
            $this->recordResult($order->payment_method, $result);
        }
    }

    /**
     * Log a gateway's answer for an order and confirm the order once it is paid.
     *
     * @param  array{orderNumber: ?string, gatewayRef: ?string, paid: bool, payload: array}  $result
     */
    protected function recordResult(string $gatewayName, array $result): void
    {
        DB::transaction(function () use ($gatewayName, $result) {
            $order = Order::query()
                ->where('number', $result['orderNumber'])
                ->with('items.product')
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return;
            }

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $gatewayName,
                'gateway_ref' => $result['gatewayRef'],
                'amount' => $order->total,
                'status' => $result['paid'] ? 'paid' : 'failed',
                'payload' => $result['payload'],
            ]);

            if ($result['paid'] && $order->payment_status !== 'paid') {
                $order->update([
                    'payment_status' => 'paid',
                    'status' => 'confirmed',
                ]);

                foreach ($order->items as $item) {
                    $item->product?->increment('sales_count', $item->qty);
                }
            }
        });
    }
}
