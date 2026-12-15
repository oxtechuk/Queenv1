<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use Illuminate\Support\Facades\Cache;

/**
 * Cached counts for the sidebar badges, so a page load does not run a count
 * query per badge. Model events flush the cache (see AppServiceProvider), and
 * the short lifetime covers bulk query-builder updates that fire no events.
 */
class NavigationBadges
{
    public const TTL_SECONDS = 60;

    protected const CACHE_KEY = 'admin.navigation-badges';

    /**
     * @return array{pending_orders: int, pending_reviews: int, low_stock: int, running_promotions: int}
     */
    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, fn (): array => [
            'pending_orders' => Order::query()->where('status', 'pending')->count(),
            'pending_reviews' => Review::query()->where('is_approved', false)->count(),
            'low_stock' => Product::query()
                ->where('status', 'active')
                ->whereTotalStock('<=', Product::LOW_STOCK_THRESHOLD)
                ->count(),
            'running_promotions' => Promotion::query()->running()->count(),
        ]);
    }

    /**
     * The badge text for a count: hidden when zero.
     */
    public static function badge(string $key): ?string
    {
        $count = static::all()[$key] ?? 0;

        return $count > 0 ? (string) $count : null;
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
