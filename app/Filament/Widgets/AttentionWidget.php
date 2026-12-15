<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Filament\Widgets\Widget;

/**
 * Items that need someone to act, each shown only to staff who can act on it.
 */
class AttentionWidget extends Widget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected string $view = 'filament.widgets.attention-widget';

    protected static ?int $sort = 21;

    /**
     * @return array{items: list<array{label: string, count: int, url: string, tone: string, icon: string}>}
     */
    protected function getViewData(): array
    {
        $items = [];

        if (static::staffCan('orders.view')) {
            $items[] = [
                'label' => __('admin.dashboard.attention.stale_orders'),
                'count' => Order::query()->where('status', 'pending')->where('created_at', '<', now()->subDay())->count(),
                'url' => OrderResource::getUrl('index', ['activeTab' => 'pending']),
                'tone' => 'warning',
                'icon' => 'heroicon-o-clock',
            ];
            $items[] = [
                'label' => __('admin.dashboard.attention.failed_payments'),
                'count' => Order::query()->where('payment_status', 'failed')->whereNotIn('status', Order::NON_REVENUE_STATUSES)->count(),
                'url' => OrderResource::getUrl('index', ['tableFilters' => ['payment_status' => ['value' => 'failed']]]),
                'tone' => 'danger',
                'icon' => 'heroicon-o-credit-card',
            ];
        }

        if (static::staffCan('reviews.view')) {
            $items[] = [
                'label' => __('admin.dashboard.attention.pending_reviews'),
                'count' => Review::query()->where('is_approved', false)->count(),
                'url' => ReviewResource::getUrl('index'),
                'tone' => 'info',
                'icon' => 'heroicon-o-star',
            ];
        }

        if (static::staffCan('products.view')) {
            $items[] = [
                'label' => __('admin.dashboard.attention.out_of_stock'),
                'count' => Product::query()->where('status', 'active')->whereTotalStock('=', 0)->count(),
                'url' => ProductResource::getUrl('index', ['tableFilters' => ['stock' => ['value' => 'out']]]),
                'tone' => 'danger',
                'icon' => 'heroicon-o-archive-box-x-mark',
            ];
        }

        return ['items' => $items];
    }
}
