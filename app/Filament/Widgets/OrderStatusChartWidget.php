<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Filament\Resources\Orders\OrderLabels;
use App\Services\AdminAppearance;
use Filament\Widgets\ChartWidget;

class OrderStatusChartWidget extends ChartWidget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected static ?int $sort = 11;

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        return static::staffCan('orders.view');
    }

    public function getHeading(): string
    {
        return __('admin.dashboard.widgets.status_chart');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = $this->period()->statusBreakdown();
        $palette = AdminAppearance::current();
        $colors = [
            'pending' => $palette['accent'],
            'confirmed' => '#3B5B7A',
            'shipped' => $palette['primary'],
            'delivered' => '#2F6B4F',
            'cancelled' => $palette['danger'],
            'returned' => $palette['sand'],
        ];

        $statuses = array_keys(array_filter($counts));

        return [
            'datasets' => [[
                'data' => array_map(fn (string $status): int => $counts[$status], $statuses),
                'backgroundColor' => array_map(fn (string $status): string => $colors[$status] ?? $palette['sand'], $statuses),
                'borderWidth' => 0,
            ]],
            'labels' => array_map(fn (string $status): string => OrderLabels::status($status), $statuses),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'cutout' => '68%',
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
