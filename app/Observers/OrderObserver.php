<?php

namespace App\Observers;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\OrderWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Keeps a timeline of order and payment status changes for the admin panel.
 */
class OrderObserver
{
    /**
     * @var list<string>
     */
    public const TRACKED_FIELDS = ['status', 'payment_status'];

    public function created(Order $order): void
    {
        $this->record($order, 'status', null, $order->status ?? 'pending');
        $this->notifyAdmins($order);
    }

    public function updated(Order $order): void
    {
        foreach (self::TRACKED_FIELDS as $field) {
            if ($order->wasChanged($field)) {
                $this->record($order, $field, $order->getOriginal($field), $order->getAttribute($field));
            }
        }

        $order->statusChangeNote = null;
    }

    public function deleting(Order $order): void
    {
        if (! in_array($order->status, OrderWorkflow::RESTOCKING_STATUSES, true)) {
            $order->items()
                ->whereNotNull('variant_id')
                ->get()
                ->each(fn (OrderItem $item): int => ProductVariant::query()
                    ->whereKey($item->variant_id)
                    ->increment('stock', $item->qty));
        }

        if ($order->status !== 'cancelled' && ($usage = $order->couponUsage()->first())) {
            Coupon::query()
                ->whereKey($usage->coupon_id)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }
    }

    protected function notifyAdmins(Order $order): void
    {
        $admins = User::query()->staff()->permission('orders.view')->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::make()
            ->title(__('admin.orders.notifications.new_title', ['number' => $order->number]))
            ->body(__('admin.orders.notifications.new_body', [
                'customer' => $order->customer_name,
                'total' => OrderLabels::money($order->total),
            ]))
            ->icon(Heroicon::OutlinedShoppingBag)
            ->iconColor('primary')
            ->actions([
                Action::make('view')
                    ->label(__('admin.orders.notifications.view'))
                    ->url(OrderResource::getUrl('view', ['record' => $order], panel: 'admin'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($admins);
    }

    protected function record(Order $order, string $field, ?string $from, string $to): void
    {
        $order->statusHistory()->create([
            'user_id' => auth()->id(),
            'field' => $field,
            'from_value' => $from,
            'to_value' => $to,
            'note' => $order->statusChangeNote,
        ]);
    }
}
