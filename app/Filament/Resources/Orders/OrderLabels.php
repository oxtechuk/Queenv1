<?php

namespace App\Filament\Resources\Orders;

use Filament\Support\Icons\Heroicon;

/**
 * Translated labels, colors and icons for order and payment states.
 */
class OrderLabels
{
    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return static::translate('statuses', ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled', 'returned']);
    }

    /**
     * @return array<string, string>
     */
    public static function paymentStatuses(): array
    {
        return static::translate('payment_statuses', ['pending', 'paid', 'failed', 'refunded']);
    }

    /**
     * @return array<string, string>
     */
    public static function paymentMethods(): array
    {
        return static::translate('payment_methods', ['card', 'apple', 'google', 'tabby', 'tamara', 'cod']);
    }

    public static function status(?string $status): string
    {
        return static::statuses()[$status] ?? (string) $status;
    }

    public static function paymentStatus(?string $status): string
    {
        return static::paymentStatuses()[$status] ?? (string) $status;
    }

    public static function paymentMethod(?string $method): string
    {
        return static::paymentMethods()[$method] ?? (string) $method;
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'confirmed' => 'info',
            'shipped' => 'primary',
            'delivered' => 'success',
            'cancelled' => 'danger',
            default => 'gray',
        };
    }

    public static function paymentStatusColor(?string $status): string
    {
        return match ($status) {
            'paid' => 'success',
            'failed' => 'danger',
            'refunded' => 'gray',
            default => 'warning',
        };
    }

    public static function statusIcon(?string $status): Heroicon
    {
        return match ($status) {
            'pending' => Heroicon::OutlinedClock,
            'confirmed' => Heroicon::OutlinedCheckBadge,
            'shipped' => Heroicon::OutlinedTruck,
            'delivered' => Heroicon::OutlinedHomeModern,
            'cancelled' => Heroicon::OutlinedXCircle,
            default => Heroicon::OutlinedArrowUturnLeft,
        };
    }

    public static function money(float|int|null $amount): string
    {
        return number_format((float) $amount, 2).' '.__('admin.common.currency');
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    protected static function translate(string $group, array $keys): array
    {
        return collect($keys)
            ->mapWithKeys(fn (string $key): array => [$key => __("admin.orders.{$group}.{$key}")])
            ->all();
    }
}
