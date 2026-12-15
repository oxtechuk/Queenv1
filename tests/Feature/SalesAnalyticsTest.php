<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Size;
use App\Models\User;
use App\Services\SalesAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected Product $abaya;

    protected Product $hijab;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 12:00:00');

        $this->abaya = Product::query()->create(['code' => 'A1', 'slug' => 'a1', 'name_ar' => 'عباية', 'price' => 400]);
        $this->hijab = Product::query()->create(['code' => 'H1', 'slug' => 'h1', 'name_ar' => 'طرحة', 'price' => 100]);
        $this->abaya->categories()->attach(Category::query()->create(['slug' => 'abayas', 'name_ar' => 'عبايات']));
    }

    /**
     * @param  array<int, int>  $items  product id => qty
     */
    protected function order(array $items, array $attributes = []): Order
    {
        $products = Product::query()->whereKey(array_keys($items))->get()->keyBy('id');
        $subtotal = collect($items)->sum(fn (int $qty, int $id): float => $products[$id]->price * $qty);

        $order = Order::factory()->create(['subtotal' => $subtotal, 'shipping' => 0, 'discount' => 0, 'total' => $subtotal, ...$attributes]);

        foreach ($items as $id => $qty) {
            $order->items()->create([
                'product_id' => $id,
                'name' => $products[$id]->name_ar,
                'code' => $products[$id]->code,
                'color_name' => 'أسود',
                'size' => 'M',
                'unit_price' => $products[$id]->price,
                'qty' => $qty,
                'line_total' => $products[$id]->price * $qty,
            ]);
        }

        return $order;
    }

    protected function last30Days(): SalesAnalytics
    {
        return SalesAnalytics::fromFilters(['preset' => '30d']);
    }

    public function test_summary_excludes_cancelled_and_returned_orders(): void
    {
        $this->order([$this->abaya->id => 1], ['discount' => 40, 'total' => 360, 'shipping' => 0]);
        $this->order([$this->hijab->id => 2]);
        $this->order([$this->abaya->id => 3], ['status' => 'cancelled']);
        $this->order([$this->abaya->id => 1], ['status' => 'returned']);
        $this->order([$this->abaya->id => 1], ['created_at' => now()->subDays(45)]);

        $summary = $this->last30Days()->summary();

        $this->assertSame(560.0, $summary['revenue']);
        $this->assertSame(2, $summary['orders']);
        $this->assertSame(280.0, $summary['average_order']);
        $this->assertSame(3, $summary['items_sold']);
        $this->assertSame(40.0, $summary['discounts']);
        $this->assertSame(1, $summary['cancelled']);
        $this->assertSame(1, $summary['returned']);
    }

    public function test_previous_period_and_change(): void
    {
        $this->order([$this->abaya->id => 1]);
        $this->order([$this->hijab->id => 2], ['created_at' => now()->subDays(40)]);

        $period = $this->last30Days();

        $this->assertSame(200.0, $period->previous()->summary()['revenue']);
        $this->assertSame(100.0, SalesAnalytics::change(400, 200));
        $this->assertSame(-50.0, SalesAnalytics::change(100, 200));
        $this->assertNull(SalesAnalytics::change(100, 0));
    }

    public function test_presets_and_custom_ranges(): void
    {
        $week = SalesAnalytics::fromFilters(['preset' => '7d']);
        $this->assertSame('2026-12-09', $week->from->toDateString());
        $this->assertSame('2026-12-15', $week->until->toDateString());

        $lastMonth = SalesAnalytics::fromFilters(['preset' => 'last_month']);
        $this->assertSame('2026-11-01', $lastMonth->from->toDateString());
        $this->assertSame('2026-11-30', $lastMonth->until->toDateString());

        $swapped = SalesAnalytics::fromFilters(['preset' => 'custom', 'from' => '2026-12-10', 'until' => '2026-12-01']);
        $this->assertSame('2026-12-01', $swapped->from->toDateString());
        $this->assertSame('2026-12-10', $swapped->until->toDateString());
    }

    public function test_daily_series_is_zero_filled(): void
    {
        $this->order([$this->abaya->id => 1], ['created_at' => now()->subDays(2)]);

        $daily = SalesAnalytics::fromFilters(['preset' => '7d'])->daily();

        $this->assertCount(7, $daily);
        $this->assertSame(['revenue' => 400.0, 'orders' => 1], $daily['2026-12-13']);
        $this->assertSame(['revenue' => 0.0, 'orders' => 0], $daily['2026-12-14']);
    }

    public function test_product_category_city_and_customer_breakdowns(): void
    {
        $this->order([$this->hijab->id => 3], ['city_name' => 'جدة', 'phone' => '0500000001']);
        $this->order([$this->abaya->id => 1, $this->hijab->id => 1], ['city_name' => 'الرياض', 'phone' => '0500000001']);
        $this->order([$this->abaya->id => 1], ['city_name' => 'الرياض', 'phone' => '0500000002']);

        $period = $this->last30Days();

        $top = $period->topProducts();
        $this->assertSame([$this->hijab->id, $this->abaya->id], $top->pluck('product_id')->all());
        $this->assertSame(4, $top[0]['quantity']);

        $this->assertSame([['name_ar' => 'عبايات', 'name_en' => null, 'quantity' => 2, 'revenue' => 800.0]], $period->salesByCategory()->all());
        $this->assertSame('الرياض', $period->salesByCity()->first()['city']);

        $customers = $period->topCustomers();
        $this->assertSame('0500000001', $customers[0]['phone']);
        $this->assertSame(2, $customers[0]['orders']);
        $this->assertSame(800.0, $customers[0]['revenue']);
    }

    public function test_coupon_and_promotion_performance(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'EID']);
        $promotion = Promotion::factory()->create(['name_ar' => 'عرض العيد']);

        $withCoupon = $this->order([$this->abaya->id => 1], ['total' => 360]);
        $withCoupon->couponUsage()->create(['coupon_id' => $coupon->id, 'discount' => 40]);
        $this->order([$this->hijab->id => 1], ['promotion_id' => $promotion->id, 'promotion_discount' => 15, 'total' => 85]);

        $period = $this->last30Days();

        $this->assertSame([['code' => 'EID', 'uses' => 1, 'discount' => 40.0, 'revenue' => 360.0]], $period->couponPerformance()->all());
        $this->assertSame('عرض العيد', $period->promotionPerformance()->first()['name_ar']);
        $this->assertSame(15.0, $period->promotionPerformance()->first()['discount']);
    }

    public function test_inventory_value_and_stock_counts(): void
    {
        $color = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#000000']);
        $size = Size::query()->create(['label' => 'M']);
        $this->abaya->variants()->create(['color_id' => $color->id, 'size_id' => $size->id, 'sku' => 'A1-B-M', 'stock' => 3]);
        $this->hijab->variants()->create(['color_id' => $color->id, 'size_id' => $size->id, 'sku' => 'H1-B-M', 'stock' => 10, 'price_override' => 90]);

        $inventory = SalesAnalytics::inventory();

        $this->assertSame(13, $inventory['units']);
        $this->assertSame(2100.0, $inventory['value']);
        $this->assertSame(0, $inventory['out_of_stock']);
        $this->assertSame(1, $inventory['low_stock']);
    }

    public function test_new_customers_counts_registrations_in_the_window(): void
    {
        User::factory()->create(['role' => 'customer']);
        User::factory()->create(['role' => 'customer', 'created_at' => now()->subDays(60)]);
        User::factory()->staff()->create();

        $this->assertSame(1, $this->last30Days()->summary()['new_customers']);
    }
}
