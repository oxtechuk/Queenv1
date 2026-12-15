<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class SandboxPaymentController extends Controller
{
    public function show(Request $request, string $gateway, string $order): View
    {
        abort_unless(config('services.payments.test_mode'), 404);

        $orderModel = Order::query()
            ->where('number', $order)
            ->with('items')
            ->firstOrFail();

        $ref = (string) $request->query('ref', 'TEST-'.strtoupper($gateway));

        $completeUrl = URL::temporarySignedRoute(
            'payments.sandbox.complete',
            now()->addHours(2),
            ['gateway' => $gateway, 'order' => $orderModel->number, 'ref' => $ref]
        );

        return view('payments.sandbox', [
            'gateway' => $gateway,
            'order' => $orderModel,
            'ref' => $ref,
            'completeUrl' => $completeUrl,
        ]);
    }

    public function complete(Request $request, string $gateway, string $order): RedirectResponse
    {
        abort_unless(config('services.payments.test_mode'), 404);

        $action = $request->input('action', 'cancel');
        $ref = (string) $request->query('ref', 'TEST-'.strtoupper($gateway));
        $frontend = rtrim((string) config('services.frontend_url'), '/');

        if ($action === 'approve') {
            DB::transaction(function () use ($gateway, $order, $ref): void {
                $orderModel = Order::query()
                    ->where('number', $order)
                    ->with('items.product')
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($orderModel->payment_status !== 'paid') {
                    Payment::create([
                        'order_id' => $orderModel->id,
                        'gateway' => $gateway,
                        'gateway_ref' => $ref,
                        'amount' => $orderModel->total,
                        'status' => 'paid',
                        'payload' => ['test_mode' => true, 'result' => 'approved'],
                    ]);

                    $orderModel->update([
                        'payment_status' => 'paid',
                        'status' => 'confirmed',
                    ]);

                    foreach ($orderModel->items as $item) {
                        $item->product?->increment('sales_count', $item->qty);
                    }
                }
            });

            return redirect()->away("{$frontend}/checkout?order={$order}&status=success");
        }

        if ($action === 'fail') {
            $orderModel = Order::query()->where('number', $order)->firstOrFail();

            Payment::create([
                'order_id' => $orderModel->id,
                'gateway' => $gateway,
                'gateway_ref' => $ref,
                'amount' => $orderModel->total,
                'status' => 'failed',
                'payload' => ['test_mode' => true, 'result' => 'declined'],
            ]);

            if ($orderModel->payment_status !== 'paid') {
                $orderModel->update(['payment_status' => 'failed']);
            }

            return redirect()->away("{$frontend}/checkout?order={$order}&status=failure");
        }

        return redirect()->away("{$frontend}/checkout?order={$order}&status=cancel");
    }
}
