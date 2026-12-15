<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\Widget;

class StoreWelcomeWidget extends Widget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'filament.widgets.store-welcome-widget';

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array{greeting: string, name: string, date: string, stats: list<array{label: string, value: string}>}
     */
    /**
     * Each figure only appears for staff allowed to see that area.
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $todayOrders = Order::query()->whereDate('created_at', today());
        $stats = [];

        if ($user?->can('orders.view')) {
            $stats[] = ['label' => __('admin.dashboard.today_orders'), 'value' => number_format((clone $todayOrders)->count())];
        }

        if ($user?->can('reports.view')) {
            $revenue = (clone $todayOrders)->whereNotIn('status', Order::NON_REVENUE_STATUSES)->sum('total');
            $stats[] = ['label' => __('admin.dashboard.today_revenue'), 'value' => number_format((float) $revenue, 2).' '.__('admin.dashboard.currency')];
        }

        if ($user?->can('orders.view')) {
            $stats[] = ['label' => __('admin.dashboard.pending_orders'), 'value' => number_format(Order::query()->where('status', 'pending')->count())];
        }

        if ($user?->can('products.view')) {
            $stats[] = [
                'label' => __('admin.dashboard.low_stock'),
                'value' => number_format(Product::query()->where('status', 'active')->whereTotalStock('<=', Product::LOW_STOCK_THRESHOLD)->count()),
            ];
        }

        return [
            'greeting' => now()->hour < 12 ? __('admin.dashboard.greeting_morning') : __('admin.dashboard.greeting_evening'),
            'name' => $user?->name ?? '',
            'date' => now()->locale(app()->getLocale())->translatedFormat('l j F Y'),
            'stats' => $stats,
        ];
    }
}
