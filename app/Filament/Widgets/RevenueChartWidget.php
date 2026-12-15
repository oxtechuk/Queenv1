<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Services\AdminAppearance;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class RevenueChartWidget extends ChartWidget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        return static::staffCan('reports.view');
    }

    public function getHeading(): string
    {
        return __('admin.dashboard.widgets.revenue_chart');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $daily = $this->period()->daily();
        $palette = AdminAppearance::current();

        return [
            'datasets' => [
                [
                    'label' => __('admin.dashboard.stats.revenue'),
                    'data' => $daily->pluck('revenue')->values()->all(),
                    'borderColor' => $palette['primary'],
                    'backgroundColor' => $palette['primary'].'1F',
                    'fill' => true,
                    'tension' => 0.35,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => __('admin.dashboard.stats.orders'),
                    'data' => $daily->pluck('orders')->values()->all(),
                    'borderColor' => $palette['accent'],
                    'backgroundColor' => $palette['accent'],
                    'borderDash' => [6, 4],
                    'tension' => 0.35,
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $daily->keys()->map(fn (string $day): string => Carbon::parse($day)->locale(app()->getLocale())->translatedFormat('j M'))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left', 'grid' => ['color' => 'rgba(140,128,114,0.12)']],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'ticks' => ['precision' => 0]],
                'x' => ['grid' => ['display' => false]],
            ],
        ];
    }
}
