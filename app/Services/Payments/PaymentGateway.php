<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

interface PaymentGateway
{
    /**
     * Create a checkout / payment session for the given order.
     *
     * @return array{paymentUrl: ?string, gatewayRef: ?string, payload: array}
     */
    public function createSession(Order $order): array;

    /**
     * Parse and verify an incoming webhook request.
     *
     * @return array{verified: bool, orderNumber: ?string, gatewayRef: ?string, paid: bool, payload: array}
     */
    public function verifyWebhook(Request $request): array;
}
