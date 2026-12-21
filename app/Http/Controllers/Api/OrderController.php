<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\OrderMailer;
use App\Services\OrderService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, OrderService $orders, PaymentService $payments): JsonResponse
    {
        [$order, $paymentUrl, $clientSecret] = DB::transaction(function () use ($request, $orders, $payments): array {
            $order = $orders->create($request->validated(), $request->user('sanctum'));
            $paymentUrl = null;
            $clientSecret = null;

            if ($order->payment_method !== 'cod') {
                $useExpress = $request->boolean('express')
                    && in_array($order->payment_method, ['apple', 'google', 'card', 'stripe'], true);
                $session = $payments->initiate($order, $useExpress);
                $paymentUrl = $session['paymentUrl'];
                $clientSecret = $session['clientSecret'] ?? null;

                if ($useExpress && ! $clientSecret) {
                    throw ValidationException::withMessages([
                        'customer.payment' => [$session['error'] ?? 'تعذر تهيئة الدفع السريع حالياً.'],
                    ]);
                }

                if (! $useExpress && ! $paymentUrl) {
                    throw ValidationException::withMessages([
                        'customer.payment' => [$session['error'] ?? 'بوابة الدفع المختارة غير مفعّلة حالياً، يرجى إضافة مفاتيح البوابة في ملف .env.'],
                    ]);
                }
            }

            return [$order, $paymentUrl, $clientSecret];
        });

        app(OrderMailer::class)->sendNewOrderAlert($order->loadMissing('items'));

        return response()->json([
            'id' => $order->number,
            'status' => $order->status,
            'total' => (float) $order->total,
            'paymentUrl' => $paymentUrl,
            'clientSecret' => $clientSecret,
        ], 201);
    }

    public function pay(Request $request, string $number, PaymentService $payments): JsonResponse
    {
        $order = Order::query()->where('number', $number)->firstOrFail();

        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'الطلب مدفوع بالفعل'], 422);
        }

        $session = $payments->initiate($order);

        return response()->json([
            'redirectUrl' => $session['paymentUrl'],
            'gatewayRef' => $session['gatewayRef'],
        ]);
    }

    public function status(string $number, PaymentService $payments): JsonResponse
    {
        $order = Order::query()->where('number', $number)->firstOrFail();
        $payments->syncWithGateway($order);
        $order->refresh();

        return response()->json([
            'id' => $order->number,
            'status' => $order->status,
            'paymentStatus' => $order->payment_status,
            'paymentMethod' => $order->payment_method,
            'total' => (float) $order->total,
            'currency' => $order->currency,
        ]);
    }
}
