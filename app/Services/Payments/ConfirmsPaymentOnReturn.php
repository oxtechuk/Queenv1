<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * A gateway that can be asked directly whether an order was paid, so the order is confirmed
 * when the customer returns to the store even if the gateway's webhook has not arrived.
 */
interface ConfirmsPaymentOnReturn
{
    /**
     * @return array{orderNumber: ?string, gatewayRef: ?string, paid: bool, payload: array}|null
     */
    public function fetchResult(Order $order): ?array;
}
