<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures for the dashboard and reports.
 *
 * Revenue means the total of orders that were not cancelled or returned,
 * whatever their payment status (cash-on-delivery orders count when placed).
 */
class SalesAnalytics
{
    /**
     * @var list<string>
     */
    public const PRESETS = ['today', '7d', '30d', 'this_month', 'last_month', '90d', 'this_year', 'custom'];

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $until,
    ) {}

    /**
     * @param  array{preset?: ?string, from?: ?string, until?: ?string}  $filters
     */
    public static function fromFilters(array $filters): self
    {
        $today = CarbonImmutable::today();

        [$from, $until] = match ($filters['preset'] ?? '30d') {
            'today' => [$today, $today],
            '7d' => [$today->subDays(6), $today],
            'this_month' => [$today->startOfMonth(), $today],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            '90d' => [$today->subDays(89), $today],
            'this_year' => [$today->startOfYear(), $today],
            'custom' => [
                filled($filters['from'] ?? null) ? CarbonImmutable::parse($filters['from']) : $today->subDays(29),
                filled($filters['until'] ?? null) ? CarbonImmutable::parse($filters['until']) : $today,
            ],
            default => [$today->subDays(29), $today],
        };

        if ($from->gt($until)) {
            [$from, $until] = [$until, $from];
        }

        return new self($from->startOfDay(), $until->endOfDay());
    }

    /**
     * The window of the same length that ends right before this one.
     */
    public function previous(): self
    {
        $days = (int) $this->from->diffInDays($this->until->startOfDay()) + 1;

        return new self($this->from->subDays($days), $this->from->subSecond());
    }

    /**
     * @return Builder<Order>
     */
    public function revenueOrders(): Builder
    {
        return Order::query()
            ->whereNotIn('orders.status', Order::NON_REVENUE_STATUSES)
            ->whereBetween('orders.created_at', [$this->from, $this->until]);
    }

    /**
     * @return array{revenue: float, orders: int, average_order: float, items_sold: int, discounts: float, shipping: float, new_customers: int, cancelled: int, returned: int}
     */
    public function summary(): array
    {
        $totals = $this->revenueOrders()
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue, COALESCE(SUM(discount), 0) as discounts, COALESCE(SUM(shipping), 0) as shipping')
            ->first();

        $itemsSold = (int) DB::table('order_items')
            ->joinSub($this->revenueOrders()->select('orders.id'), 'revenue_orders', 'revenue_orders.id', '=', 'order_items.order_id')
            ->sum('order_items.qty');

        $lost = Order::query()
            ->whereBetween('created_at', [$this->from, $this->until])
            ->whereIn('status', Order::NON_REVENUE_STATUSES)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $orders = (int) $totals->orders;
        $revenue = round((float) $totals->revenue, 2);

        return [
            'revenue' => $revenue,
            'orders' => $orders,
            'average_order' => $orders > 0 ? round($revenue / $orders, 2) : 0.0,
            'items_sold' => $itemsSold,
            'discounts' => round((float) $totals->discounts, 2),
            'shipping' => round((float) $totals->shipping, 2),
            'new_customers' => User::query()->customers()->whereBetween('created_at', [$this->from, $this->until])->count(),
            'cancelled' => (int) ($lost['cancelled'] ?? 0),
            'returned' => (int) ($lost['returned'] ?? 0),
        ];
    }

    /**
     * Percentage change from `$before` to `$now`; null when there is nothing to compare with.
     */
    public static function change(float|int $now, float|int $before): ?float
    {
        if ((float) $before === 0.0) {
            return null;
        }

        return round((($now - $before) / $before) * 100, 1);
    }

    /**
     * Revenue and order count for every day in the window, zero-filled.
     *
     * @return Collection<string, array{revenue: float, orders: int}>
     */
    public function daily(): Collection
    {
        $rows = $this->revenueOrders()
            ->selectRaw('DATE(orders.created_at) as day, COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue')
            ->groupBy('day')
            ->get()
            ->keyBy(fn ($row): string => (string) $row->day);

        return collect(CarbonPeriod::create($this->from, $this->until->startOfDay()))
            ->mapWithKeys(fn ($day): array => [
                $day->toDateString() => [
                    'revenue' => round((float) ($rows[$day->toDateString()]->revenue ?? 0), 2),
                    'orders' => (int) ($rows[$day->toDateString()]->orders ?? 0),
                ],
            ]);
    }

    /**
     * Order count per status (all statuses) placed in the window.
     *
     * @return array<string, int>
     */
    public function statusBreakdown(): array
    {
        return Order::query()
            ->whereBetween('created_at', [$this->from, $this->until])
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    /**
     * @return Collection<int, array{method: string, orders: int, revenue: float}>
     */
    public function paymentMethods(): Collection
    {
        return $this->revenueOrders()
            ->selectRaw('payment_method, COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue')
            ->groupBy('payment_method')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row): array => ['method' => (string) $row->payment_method, 'orders' => (int) $row->orders, 'revenue' => round((float) $row->revenue, 2)]);
    }

    /**
     * @return Collection<int, array{product: ?Product, product_id: int, name: string, code: string, quantity: int, revenue: float}>
     */
    public function topProducts(int $limit = 10): Collection
    {
        $rows = DB::table('order_items')
            ->joinSub($this->revenueOrders()->select('orders.id'), 'revenue_orders', 'revenue_orders.id', '=', 'order_items.order_id')
            ->selectRaw('order_items.product_id, MAX(order_items.name) as name, MAX(order_items.code) as code, SUM(order_items.qty) as quantity, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.product_id')
            ->orderByDesc('quantity')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();

        $products = Product::withTrashed()->with('primaryImage')->whereKey($rows->pluck('product_id'))->get()->keyBy('id');

        return $rows->map(fn ($row): array => [
            'product' => $products->get($row->product_id),
            'product_id' => (int) $row->product_id,
            'name' => (string) $row->name,
            'code' => (string) $row->code,
            'quantity' => (int) $row->quantity,
            'revenue' => round((float) $row->revenue, 2),
        ]);
    }

    /**
     * A product in several categories counts toward each of them.
     *
     * @return Collection<int, array{name_ar: string, name_en: ?string, quantity: int, revenue: float}>
     */
    public function salesByCategory(): Collection
    {
        return DB::table('order_items')
            ->joinSub($this->revenueOrders()->select('orders.id'), 'revenue_orders', 'revenue_orders.id', '=', 'order_items.order_id')
            ->join('category_product', 'category_product.product_id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'category_product.category_id')
            ->selectRaw('categories.id, MAX(categories.name_ar) as name_ar, MAX(categories.name_en) as name_en, SUM(order_items.qty) as quantity, SUM(order_items.line_total) as revenue')
            ->groupBy('categories.id')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row): array => ['name_ar' => (string) $row->name_ar, 'name_en' => $row->name_en, 'quantity' => (int) $row->quantity, 'revenue' => round((float) $row->revenue, 2)]);
    }

    /**
     * @return Collection<int, array{city: string, orders: int, revenue: float}>
     */
    public function salesByCity(int $limit = 15): Collection
    {
        return $this->revenueOrders()
            ->selectRaw("COALESCE(city_name, '—') as city, COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue")
            ->groupBy('city')
            ->orderByDesc('orders')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => ['city' => (string) $row->city, 'orders' => (int) $row->orders, 'revenue' => round((float) $row->revenue, 2)]);
    }

    /**
     * Customers grouped by phone, so guest checkouts are included.
     *
     * @return Collection<int, array{name: string, phone: string, orders: int, revenue: float}>
     */
    public function topCustomers(int $limit = 10): Collection
    {
        return $this->revenueOrders()
            ->selectRaw('phone, MAX(customer_name) as name, COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue')
            ->groupBy('phone')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => ['name' => (string) $row->name, 'phone' => (string) $row->phone, 'orders' => (int) $row->orders, 'revenue' => round((float) $row->revenue, 2)]);
    }

    /**
     * @return Collection<int, array{code: string, uses: int, discount: float, revenue: float}>
     */
    public function couponPerformance(): Collection
    {
        return DB::table('coupon_usages')
            ->join('coupons', 'coupons.id', '=', 'coupon_usages.coupon_id')
            ->joinSub($this->revenueOrders()->select('orders.id', 'orders.total'), 'revenue_orders', 'revenue_orders.id', '=', 'coupon_usages.order_id')
            ->selectRaw('coupons.code, COUNT(*) as uses, SUM(coupon_usages.discount) as discount, SUM(revenue_orders.total) as revenue')
            ->groupBy('coupons.code')
            ->orderByDesc('uses')
            ->get()
            ->map(fn ($row): array => ['code' => (string) $row->code, 'uses' => (int) $row->uses, 'discount' => round((float) $row->discount, 2), 'revenue' => round((float) $row->revenue, 2)]);
    }

    /**
     * @return Collection<int, array{name_ar: string, name_en: ?string, orders: int, discount: float, revenue: float}>
     */
    public function promotionPerformance(): Collection
    {
        return $this->revenueOrders()
            ->join('promotions', 'promotions.id', '=', 'orders.promotion_id')
            ->selectRaw('promotions.id, MAX(promotions.name_ar) as name_ar, MAX(promotions.name_en) as name_en, COUNT(*) as orders, SUM(orders.promotion_discount) as discount, SUM(orders.total) as revenue')
            ->groupBy('promotions.id')
            ->orderByDesc('orders')
            ->get()
            ->map(fn ($row): array => ['name_ar' => (string) $row->name_ar, 'name_en' => $row->name_en, 'orders' => (int) $row->orders, 'discount' => round((float) $row->discount, 2), 'revenue' => round((float) $row->revenue, 2)]);
    }

    /**
     * Current stock position (not tied to the date window).
     *
     * @return array{units: int, value: float, out_of_stock: int, low_stock: int}
     */
    public static function inventory(): array
    {
        $stock = ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereNull('products.deleted_at')
            ->where('products.status', 'active')
            ->selectRaw('COALESCE(SUM(product_variants.stock), 0) as units, COALESCE(SUM(product_variants.stock * COALESCE(product_variants.price_override, products.price)), 0) as value')
            ->first();

        $active = Product::query()->where('status', 'active');

        return [
            'units' => (int) $stock->units,
            'value' => round((float) $stock->value, 2),
            'out_of_stock' => (clone $active)->whereTotalStock('=', 0)->count(),
            'low_stock' => (clone $active)->lowStock()->count(),
        ];
    }
}
