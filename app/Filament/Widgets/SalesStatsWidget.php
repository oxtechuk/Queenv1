<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Filament\Resources\Orders\OrderLabels;
use App\Services\SalesAnalytics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesStatsWidget extends StatsOverviewWidget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return static::staffCan('reports.view');
    }

    protected function getColumns(): int
    {
        return 4;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $period = $this->period();
        $now = $period->summary();
        $before = $period->previous()->summary();
        $daily = $period->daily();

        return [
            $this->stat('revenue', OrderLabels::money($now['revenue']), $now['revenue'], $before['revenue'], $daily->pluck('revenue')->all(), Heroicon::OutlinedBanknotes),
            $this->stat('orders', number_format($now['orders']), $now['orders'], $before['orders'], $daily->pluck('orders')->all(), Heroicon::OutlinedShoppingBag),
            $this->stat('average_order', OrderLabels::money($now['average_order']), $now['average_order'], $before['average_order'], null, Heroicon::OutlinedReceiptPercent),
            $this->stat('new_customers', number_format($now['new_customers']), $now['new_customers'], $before['new_customers'], null, Heroicon::OutlinedUserPlus),
        ];
    }

    /**
     * @param  list<float|int>|null  $chart
     */
    protected function stat(string $key, string $value, float|int $now, float|int $before, ?array $chart, Heroicon $icon): Stat
    {
        $change = SalesAnalytics::change($now, $before);

        $stat = Stat::make(__("admin.dashboard.stats.{$key}"), $value)->icon($icon);

        if ($change === null) {
            $stat->description(__('admin.dashboard.no_comparison'))->color('gray');
        } else {
            $isUp = $change >= 0;

            $stat->description(__($isUp ? 'admin.dashboard.change_up' : 'admin.dashboard.change_down', ['value' => ($isUp ? '+' : '').$change]))
                ->descriptionIcon($isUp ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color($isUp ? 'success' : 'danger');
        }

        if ($chart !== null && count($chart) > 1) {
            $stat->chart($chart);
        }

        return $stat;
    }
}
