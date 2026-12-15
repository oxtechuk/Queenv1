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
            'card', 'apple', 'moyasar' => app(MoyasarGateway::class),
            'tabby' => app(TabbyGateway::class),
            'tamara' => app(TamaraGateway::class),
            default => null,
        };
    }

    public function initiate(Order $order): array
    {
        $gateway = $this->gatewayFor($order->payment_method);
        if (! $gateway) {
            return ['paymentUrl' => null, 'gatewayRef' => null];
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

        return ['ok' => true, 'status' => 200];
    }
}
