<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Reports;
use App\Filament\Widgets\AttentionWidget;
use App\Filament\Widgets\CouponPerformanceWidget;
use App\Filament\Widgets\LatestOrdersWidget;
use App\Filament\Widgets\LowStockWidget;
use App\Filament\Widgets\OrderStatusChartWidget;
use App\Filament\Widgets\PaymentMethodsChartWidget;
use App\Filament\Widgets\RevenueChartWidget;
use App\Filament\Widgets\SalesByCityWidget;
use App\Filament\Widgets\SalesStatsWidget;
use App\Filament\Widgets\StoreWelcomeWidget;
use App\Filament\Widgets\TopProductsWidget;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\NavigationBadges;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $product = Product::query()->create(['code' => 'A1', 'slug' => 'a1', 'name_ar' => 'عباية زين', 'price' => 400]);
        $order = Order::factory()->create(['total' => 400, 'city_name' => 'الرياض', 'created_at' => now()->subDays(2)]);
        $order->items()->create([
            'product_id' => $product->id, 'name' => 'عباية زين', 'code' => 'A1', 'color_name' => 'أسود',
            'size' => 'M', 'unit_price' => 400, 'qty' => 1, 'line_total' => 400,
        ]);
    }

    public function test_dashboard_and_every_widget_render_for_super_admin(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        $this->get('/lunchlab')->assertOk();

        $filters = ['preset' => '7d'];

        foreach ([
            SalesStatsWidget::class, RevenueChartWidget::class, OrderStatusChartWidget::class, PaymentMethodsChartWidget::class,
            SalesByCityWidget::class, TopProductsWidget::class, AttentionWidget::class, CouponPerformanceWidget::class,
            LatestOrdersWidget::class, LowStockWidget::class,
        ] as $widget) {
            Livewire::test($widget, ['pageFilters' => $filters])->assertOk();
        }

        Livewire::test(SalesStatsWidget::class, ['pageFilters' => $filters])->assertSee('400.00');
        Livewire::test(TopProductsWidget::class, ['pageFilters' => $filters])->assertSee('عباية زين');
    }

    public function test_dashboard_renders_widgets_inline_and_loads_no_external_fonts(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        $this->get('/lunchlab')
            ->assertOk()
            ->assertSee('عباية زين')
            ->assertDontSee('fonts.googleapis.com');
    }

    public function test_sidebar_badge_cache_refreshes_when_orders_change(): void
    {
        $this->assertSame('1', NavigationBadges::badge('pending_orders'));

        Order::factory()->create();

        $this->assertSame('2', NavigationBadges::badge('pending_orders'));
    }

    public function test_dashboard_filters_switch_to_a_custom_range(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Dashboard::class)
            ->set('filters.preset', 'custom')
            ->set('filters.from', now()->subDays(1)->toDateString())
            ->assertOk();

        Livewire::test(SalesStatsWidget::class, ['pageFilters' => ['preset' => 'today']])->assertDontSee('400.00');
    }

    public function test_sales_widgets_are_hidden_from_staff_without_reports_permission(): void
    {
        $this->actingAs(User::factory()->staff('order_staff')->create());

        $this->assertFalse(SalesStatsWidget::canView());
        $this->assertFalse(RevenueChartWidget::canView());
        $this->assertTrue(LatestOrdersWidget::canView());
        $this->assertFalse(CouponPerformanceWidget::canView());

        Livewire::test(StoreWelcomeWidget::class)
            ->assertSee(__('admin.dashboard.today_orders'))
            ->assertDontSee(__('admin.dashboard.today_revenue'));
    }

    public function test_reports_page_needs_reports_permission(): void
    {
        $this->actingAs(User::factory()->staff('order_staff')->create());
        $this->get(Reports::getUrl())->assertForbidden();

        $this->actingAs(User::factory()->staff('accountant')->create());
        $this->get(Reports::getUrl())->assertOk()->assertSee('عباية زين');
    }

    public function test_report_export_is_excel_friendly_csv(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        $page = Livewire::test(Reports::class)->instance();

        ob_start();
        $page->export('products')->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('"عباية زين",A1,1,400', $csv);
    }
}
