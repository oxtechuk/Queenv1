<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Filament\Resources\Orders\OrderLabels;
use App\Services\AdminAppearance;
use Filament\Widgets\ChartWidget;

class PaymentMethodsChartWidget extends ChartWidget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected static ?int $sort = 41;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return static::staffCan('reports.view');
    }

    public function getHeading(): string
    {
        return __('admin.dashboard.widgets.payment_methods');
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
        $methods = $this->period()->paymentMethods();
        $palette = AdminAppearance::current();
        $colors = [$palette['primary'], $palette['accent'], $palette['danger'], $palette['sand'], '#3B5B7A'];

        return [
            'datasets' => [[
                'data' => $methods->pluck('orders')->all(),
                'backgroundColor' => array_slice($colors, 0, max(1, $methods->count())),
                'borderWidth' => 0,
            ]],
            'labels' => $methods->map(fn (array $row): string => OrderLabels::paymentMethod($row['method']))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'cutout' => '62%',
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
