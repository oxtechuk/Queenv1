<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only place order and payment statuses move from the admin panel, so
 * stock and coupon side effects stay consistent with each transition.
 */
class OrderWorkflow
{
    /**
     * @var array<string, list<string>>
     */
    public const STATUS_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['shipped', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    /**
     * @var array<string, list<string>>
     */
    public const PAYMENT_TRANSITIONS = [
        'pending' => ['paid', 'failed'],
        'failed' => ['paid'],
        'paid' => ['refunded'],
        'refunded' => [],
    ];

    /**
     * Statuses that put the ordered units back on the shelf.
     *
     * @var list<string>
     */
    public const RESTOCKING_STATUSES = ['cancelled', 'returned'];

    public function canMoveTo(Order $order, string $status): bool
    {
        return in_array($status, self::STATUS_TRANSITIONS[$order->status] ?? [], true);
    }

    public function canMovePaymentTo(Order $order, string $paymentStatus): bool
    {
        return in_array($paymentStatus, self::PAYMENT_TRANSITIONS[$order->payment_status] ?? [], true);
    }

    public function moveTo(Order $order, string $status, ?string $trackingNumber = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $status, $trackingNumber, $note): Order {
            $order = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $this->canMoveTo($order, $status)) {
                throw new InvalidArgumentException("Order {$order->number} cannot move from {$order->status} to {$status}.");
            }

            if (in_array($status, self::RESTOCKING_STATUSES, true)) {
                $this->restock($order);
            }

            if ($status === 'cancelled') {
                $this->releaseCoupon($order);
            }

            $order->statusChangeNote = $note;
            $order->status = $status;

            if (filled($trackingNumber)) {
                $order->tracking_number = $trackingNumber;
            }

            $order->save();

            return $order;
        });
    }

    public function movePaymentTo(Order $order, string $paymentStatus, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $paymentStatus, $note): Order {
            $order = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $this->canMovePaymentTo($order, $paymentStatus)) {
                throw new InvalidArgumentException("Order {$order->number} payment cannot move from {$order->payment_status} to {$paymentStatus}.");
            }

            $order->statusChangeNote = $note;
            $order->payment_status = $paymentStatus;
            $order->save();

            return $order;
        });
    }

    protected function restock(Order $order): void
    {
        $order->items()
            ->whereNotNull('variant_id')
            ->get()
            ->each(fn (OrderItem $item): int => ProductVariant::query()
                ->whereKey($item->variant_id)
                ->increment('stock', $item->qty));
    }

    protected function releaseCoupon(Order $order): void
    {
        $usage = $order->couponUsage()->first();

        if ($usage === null) {
            return;
        }

        Coupon::query()->whereKey($usage->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
        $usage->delete();
    }
}
