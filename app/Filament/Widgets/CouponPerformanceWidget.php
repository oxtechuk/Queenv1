<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Filament\Resources\Orders\OrderLabels;
use Filament\Widgets\Widget;

class CouponPerformanceWidget extends Widget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected string $view = 'filament.widgets.coupon-performance-widget';

    protected static ?int $sort = 42;

    public static function canView(): bool
    {
        return static::staffCan('coupons.view');
    }

    /**
     * @return array{coupons: list<array{code: string, uses: int, discount: string, revenue: string}>}
     */
    protected function getViewData(): array
    {
        return [
            'coupons' => $this->period()->couponPerformance()->take(6)->map(fn (array $row): array => [
                'code' => $row['code'],
                'uses' => $row['uses'],
                'discount' => OrderLabels::money($row['discount']),
                'revenue' => OrderLabels::money($row['revenue']),
            ])->all(),
        ];
    }
}
