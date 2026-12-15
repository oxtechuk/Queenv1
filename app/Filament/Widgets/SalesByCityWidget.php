<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Services\AdminAppearance;
use Filament\Widgets\ChartWidget;

class SalesByCityWidget extends ChartWidget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected static ?int $sort = 40;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return static::staffCan('reports.view');
    }

    public function getHeading(): string
    {
        return __('admin.dashboard.widgets.cities');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $cities = $this->period()->salesByCity(6);

        return [
            'datasets' => [[
                'label' => __('admin.dashboard.stats.orders'),
                'data' => $cities->pluck('orders')->all(),
                'backgroundColor' => AdminAppearance::current()['primary'],
                'borderRadius' => 6,
                'maxBarThickness' => 22,
            ]],
            'labels' => $cities->pluck('city')->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => 'rgba(140,128,114,0.12)']],
                'y' => ['grid' => ['display' => false]],
            ],
        ];
    }
}
