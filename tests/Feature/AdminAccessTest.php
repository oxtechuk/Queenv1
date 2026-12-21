<?php

namespace Tests\Feature;

use App\Filament\Pages\Appearance;
use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\AdminPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_account_without_a_role_cannot_enter_the_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/lunchlab')
            ->assertForbidden();
    }

    public function test_existing_admins_become_super_admins_when_permissions_are_introduced(): void
    {
        $legacyAdmin = User::factory()->create(['role' => 'admin']);

        $migration = require database_path('migrations/2026_12_01_230351_seed_admin_roles_and_permissions.php');
        $migration->up();

        $this->assertTrue($legacyAdmin->fresh()->isSuperAdmin());
    }

    public function test_order_staff_reach_orders_but_not_marketing_or_catalog_editing(): void
    {
        $this->actingAs(User::factory()->staff('order_staff')->create());
        $product = Product::query()->create(['code' => 'P1', 'slug' => 'p1', 'name_ar' => 'عباية', 'price' => 300]);

        $this->get('/lunchlab/orders')->assertOk();
        $this->get('/lunchlab/products')->assertOk();
        $this->get('/lunchlab/products/create')->assertForbidden();
        $this->get("/lunchlab/products/{$product->id}/edit")->assertForbidden();
        $this->get('/lunchlab/coupons')->assertForbidden();
        $this->get('/lunchlab/staff')->assertForbidden();
        $this->get('/lunchlab/appearance')->assertForbidden();
    }

    public function test_view_only_staff_get_no_delete_or_bulk_edit_actions(): void
    {
        $product = Product::query()->create(['code' => 'P1', 'slug' => 'p1', 'name_ar' => 'عباية', 'price' => 300]);
        $review = Review::query()->create(['product_id' => $product->id, 'name' => 'نورة', 'rating' => 5, 'body' => 'رائعة']);

        $this->actingAs(User::factory()->staff('order_staff')->create());

        Livewire::test(ListProducts::class)
            ->assertTableActionHidden('delete', $product)
            ->assertTableBulkActionHidden('changeStatus')
            ->assertTableBulkActionHidden('delete');

        Livewire::test(ListReviews::class)
            ->assertTableActionHidden('reply', $review)
            ->assertTableBulkActionHidden('approve');

        $this->actingAs(User::factory()->staff('catalog_manager')->create());

        Livewire::test(ListProducts::class)
            ->assertTableActionVisible('delete', $product)
            ->assertTableBulkActionVisible('changeStatus');
    }

    public function test_orders_cannot_be_created_and_require_delete_permission_to_delete(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->staff('order_staff')->create());
        $this->assertFalse(OrderResource::canDelete($order));
        $this->assertFalse(OrderResource::canCreate());

        $this->actingAs(User::factory()->staff()->create());
        $this->assertTrue(OrderResource::canDelete($order));
        $this->assertFalse(OrderResource::canCreate());
    }

    public function test_workflow_actions_need_order_update_permission(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->staff('accountant')->create());
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertOk()
            ->assertActionHidden('confirm');

        $this->actingAs(User::factory()->staff('order_staff')->create());
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionVisible('confirm');
    }

    public function test_new_order_notifications_only_reach_staff_who_can_see_orders(): void
    {
        $orderStaff = User::factory()->staff('order_staff')->create();
        $catalog = User::factory()->staff('catalog_manager')->create();

        Order::factory()->create();

        $this->assertSame(1, $orderStaff->notifications()->count());
        $this->assertSame(0, $catalog->notifications()->count());
    }

    public function test_super_admin_creates_staff_with_a_role(): void
    {
        $this->actingAs(User::factory()->staff()->create());
        $role = Role::findByName('marketing');

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'ريم',
                'email' => 'reem@example.com',
                'password' => 'secret-pass',
                'roles' => [$role->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $staff = User::query()->where('email', 'reem@example.com')->firstOrFail();

        $this->assertSame('admin', $staff->role);
        $this->assertTrue($staff->hasRole('marketing'));
        $this->assertTrue(Hash::check('secret-pass', $staff->password));
        $this->assertFalse($staff->can('orders.view'));
        $this->assertTrue($staff->can('coupons.create'));
    }

    public function test_last_super_admin_cannot_be_deleted_or_demoted(): void
    {
        $owner = User::factory()->staff()->create();
        $this->actingAs($owner);

        Livewire::test(ListStaff::class)->assertTableActionHidden('delete', $owner);

        Livewire::test(EditStaff::class, ['record' => $owner->getRouteKey()])
            ->fillForm(['roles' => [Role::findByName('marketing')->id]])
            ->call('save');

        $this->assertTrue($owner->fresh()->isSuperAdmin());
    }

    public function test_staff_managers_cannot_touch_super_admins_or_grant_super_admin(): void
    {
        $owner = User::factory()->staff()->create();
        $peopleRole = Role::create(['name' => 'people_ops', 'guard_name' => 'web']);
        $peopleRole->givePermissionTo(['staff.view', 'staff.create', 'staff.update', 'staff.delete']);
        $this->actingAs(User::factory()->staff('people_ops')->create());

        $this->get("/lunchlab/staff/{$owner->id}/edit")->assertForbidden();

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'متسلل',
                'email' => 'x@example.com',
                'password' => 'secret-pass',
                'roles' => [Role::findByName(AdminPermissions::SUPER_ADMIN)->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['roles']);
    }

    public function test_custom_role_is_created_with_selected_permissions_only(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'warehouse',
                'permission_groups' => ['products' => ['products.view', 'not.a.permission']],
            ])
            ->call('create')
            ->assertHasFormErrors(['permission_groups.products.1']);

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'warehouse',
                'permission_groups' => [
                    'orders' => ['orders.view', 'orders.update'],
                    'products' => ['products.view'],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing(
            ['orders.view', 'orders.update', 'products.view'],
            Role::findByName('warehouse')->permissions->pluck('name')->all(),
        );
    }

    public function test_super_admin_role_cannot_be_edited(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        $this->get('/lunchlab/roles/'.Role::findByName(AdminPermissions::SUPER_ADMIN)->id.'/edit')->assertForbidden();
    }

    public function test_changes_are_recorded_in_the_activity_log(): void
    {
        $admin = User::factory()->staff()->create();
        $this->actingAs($admin);
        $product = Product::query()->create(['code' => 'P1', 'slug' => 'p1', 'name_ar' => 'عباية', 'price' => 300]);

        $product->update(['price' => 350]);

        $activity = Activity::query()->where('subject_type', Product::class)->where('event', 'updated')->latest('id')->firstOrFail();

        $this->assertTrue($activity->causer->is($admin));
        $this->assertEquals(300, $activity->attribute_changes['old']['price']);
        $this->assertEquals(350, $activity->attribute_changes['attributes']['price']);

        Livewire::test(ListActivities::class)->assertCanSeeTableRecords([$activity]);
    }

    public function test_appearance_page_needs_its_permission(): void
    {
        $this->actingAs(User::factory()->staff('catalog_manager')->create());
        $this->get(Appearance::getUrl())->assertForbidden();

        $this->actingAs(User::factory()->staff('store_manager')->create());
        $this->get(Appearance::getUrl())->assertOk();
    }
}
