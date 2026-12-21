<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingCity;
use App\Models\Size;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class OrderAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->staff()->create();
    }

    /**
     * An order holding 2 units of a variant that has 5 left, placed with a coupon.
     *
     * @return array{0: Order, 1: ProductVariant, 2: Coupon}
     */
    protected function orderWithStockAndCoupon(array $attributes = []): array
    {
        $product = Product::query()->create(['code' => 'QS1', 'slug' => 'qs1', 'name_ar' => 'عباية', 'price' => 300]);
        $variant = $product->variants()->create([
            'color_id' => Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#000000'])->id,
            'size_id' => Size::query()->create(['label' => 'M'])->id,
            'sku' => 'QS1-BLACK-M',
            'stock' => 5,
        ]);
        $coupon = Coupon::factory()->create(['used_count' => 1]);

        $order = Order::factory()->create($attributes);
        $order->items()->create([
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'name' => 'عباية',
            'code' => 'QS1',
            'color_name' => 'أسود',
            'size' => 'M',
            'unit_price' => 300,
            'qty' => 2,
            'line_total' => 600,
        ]);
        $order->couponUsage()->create(['coupon_id' => $coupon->id, 'discount' => 30]);

        return [$order, $variant, $coupon];
    }

    public function test_workflow_follows_the_allowed_path_and_rejects_skips(): void
    {
        $order = Order::factory()->create();
        $workflow = app(OrderWorkflow::class);

        $this->assertFalse($workflow->canMoveTo($order, 'shipped'));
        $this->assertFalse($workflow->canMoveTo($order, 'delivered'));

        $order = $workflow->moveTo($order, 'confirmed');
        $order = $workflow->moveTo($order, 'shipped', trackingNumber: 'SMSA-1');
        $order = $workflow->moveTo($order, 'delivered');

        $this->assertSame('delivered', $order->status);
        $this->assertSame('SMSA-1', $order->tracking_number);
        $this->assertFalse($workflow->canMoveTo($order, 'cancelled'));

        $this->expectException(InvalidArgumentException::class);
        $workflow->moveTo($order, 'pending');
    }

    public function test_cancelling_restocks_items_and_releases_the_coupon(): void
    {
        [$order, $variant, $coupon] = $this->orderWithStockAndCoupon();

        app(OrderWorkflow::class)->moveTo($order, 'cancelled', note: 'طلب العميل');

        $this->assertSame(7, $variant->fresh()->stock);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertDatabaseMissing('coupon_usages', ['order_id' => $order->id]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'to_value' => 'cancelled',
            'note' => 'طلب العميل',
        ]);
    }

    public function test_return_restocks_but_keeps_the_coupon_usage(): void
    {
        [$order, $variant, $coupon] = $this->orderWithStockAndCoupon(['status' => 'delivered']);

        app(OrderWorkflow::class)->moveTo($order, 'returned');

        $this->assertSame(7, $variant->fresh()->stock);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_payment_transitions(): void
    {
        $order = Order::factory()->create();
        $workflow = app(OrderWorkflow::class);

        $this->assertFalse($workflow->canMovePaymentTo($order, 'refunded'));

        $order = $workflow->movePaymentTo($order, 'paid');
        $order = $workflow->movePaymentTo($order, 'refunded');

        $this->assertSame('refunded', $order->payment_status);
        $this->assertFalse($workflow->canMovePaymentTo($order, 'paid'));
    }

    public function test_view_page_shows_only_valid_actions_and_runs_them(): void
    {
        $this->actingAs($this->admin);
        $order = Order::factory()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('confirm')
            ->assertActionHidden('ship')
            ->assertActionHidden('deliver')
            ->callAction('confirm', data: ['note' => 'تم التواصل'])
            ->assertHasNoActionErrors()
            ->assertActionHidden('confirm')
            ->assertActionVisible('ship')
            ->callAction('ship', data: ['tracking_number' => 'ARAMEX-99'])
            ->assertHasNoActionErrors();

        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertSame('ARAMEX-99', $order->tracking_number);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $this->admin->id,
            'to_value' => 'confirmed',
            'note' => 'تم التواصل',
        ]);
    }

    public function test_list_tabs_filter_by_status(): void
    {
        $this->actingAs($this->admin);
        $pending = Order::factory()->create();
        $shipped = Order::factory()->create(['status' => 'shipped']);

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords([$pending, $shipped])
            ->set('activeTab', 'shipped')
            ->assertCanSeeTableRecords([$shipped])
            ->assertCanNotSeeTableRecords([$pending]);
    }

    public function test_orders_cannot_be_created_from_the_panel(): void
    {
        $this->actingAs($this->admin)
            ->get('/lunchlab/orders/create')
            ->assertNotFound();
    }

    public function test_editing_the_city_updates_the_stored_city_name(): void
    {
        $this->actingAs($this->admin);
        $city = ShippingCity::query()->create(['name_ar' => 'جدة', 'rate' => 30]);
        $order = Order::factory()->create();

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['city_id' => $city->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('جدة', $order->fresh()->city_name);
    }

    public function test_invoice_requires_a_panel_user(): void
    {
        $order = Order::factory()->create();

        $this->get(route('admin.orders.invoice', $order))->assertRedirect();

        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get(route('admin.orders.invoice', $order))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee($order->number);
    }

    public function test_new_order_notifies_admins(): void
    {
        $order = Order::factory()->create();

        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertStringContainsString($order->number, $this->admin->notifications()->first()->data['title']);
    }

    public function test_whatsapp_phone_is_converted_to_international_format(): void
    {
        $this->assertSame('966501234567', ViewOrder::internationalPhone('0501234567'));
        $this->assertSame('966501234567', ViewOrder::internationalPhone('+966 50 123 4567'));
        $this->assertSame('966501234567', ViewOrder::internationalPhone('00966501234567'));
    }

    public function test_admin_can_delete_orders_from_table_and_restock_items(): void
    {
        $this->actingAs($this->admin);
        [$order, $variant, $coupon] = $this->orderWithStockAndCoupon();

        Livewire::test(ListOrders::class)
            ->assertTableActionVisible('delete', $order)
            ->callTableAction('delete', $order);

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $order->id]);
        $this->assertDatabaseMissing('coupon_usages', ['order_id' => $order->id]);
        $this->assertSame(7, $variant->fresh()->stock);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_admin_can_bulk_delete_orders_and_view_order_delete(): void
    {
        $this->actingAs($this->admin);
        $orderA = Order::factory()->create();
        $orderB = Order::factory()->create();

        Livewire::test(ListOrders::class)
            ->assertTableBulkActionVisible('delete')
            ->callTableBulkAction('delete', [$orderA, $orderB]);

        $this->assertDatabaseMissing('orders', ['id' => $orderA->id]);
        $this->assertDatabaseMissing('orders', ['id' => $orderB->id]);

        $orderC = Order::factory()->create();
        Livewire::test(ViewOrder::class, ['record' => $orderC->getRouteKey()])
            ->assertActionVisible('delete')
            ->callAction('delete');

        $this->assertDatabaseMissing('orders', ['id' => $orderC->id]);
    }
}
