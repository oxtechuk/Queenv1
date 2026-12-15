<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Colors\Pages\ManageColors;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Filament\Resources\Fabrics\Pages\ManageFabrics;
use App\Filament\Resources\Promotions\Pages\CreatePromotion;
use App\Filament\Resources\Promotions\Pages\ListPromotions;
use App\Filament\Resources\Sizes\Pages\ManageSizes;
use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Size;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DiscountAndCatalogAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->staff()->create());
    }

    public function test_coupon_is_saved_uppercase_with_its_rules(): void
    {
        Livewire::test(CreateCoupon::class)
            ->fillForm([
                'code' => 'ramadan25',
                'type' => 'percent',
                'value' => 25,
                'max_discount' => 150,
                'per_customer_limit' => 1,
                'first_order_only' => true,
                'applies_to' => 'all',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('coupons', [
            'code' => 'RAMADAN25',
            'value' => 25,
            'max_discount' => 150,
            'per_customer_limit' => 1,
            'first_order_only' => true,
        ]);
    }

    public function test_free_shipping_coupon_needs_no_value(): void
    {
        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'SHIP', 'type' => 'free_shipping', 'applies_to' => 'all'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(0.0, Coupon::query()->where('code', 'SHIP')->value('value') + 0.0);
    }

    public function test_percent_coupon_cannot_exceed_100(): void
    {
        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'TOO', 'type' => 'percent', 'value' => 120, 'applies_to' => 'all'])
            ->call('create')
            ->assertHasFormErrors(['value']);
    }

    public function test_category_scoped_coupon_requires_categories(): void
    {
        $category = Category::query()->create(['slug' => 'abayas', 'name_ar' => 'عبايات']);

        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'CAT', 'type' => 'fixed', 'value' => 30, 'applies_to' => 'categories'])
            ->call('create')
            ->assertHasFormErrors(['categories']);

        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'CAT', 'type' => 'fixed', 'value' => 30, 'applies_to' => 'categories', 'categories' => [$category->id]])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(Coupon::query()->where('code', 'CAT')->firstOrFail()->categories->contains($category));
    }

    public function test_batch_generation_creates_unique_single_use_codes(): void
    {
        Livewire::test(ListCoupons::class)
            ->callAction('generateBatch', data: [
                'prefix' => 'VIP',
                'quantity' => 15,
                'type' => 'fixed',
                'value' => 50,
                'per_customer_limit' => 1,
            ])
            ->assertHasNoActionErrors();

        $codes = Coupon::query()->pluck('code');

        $this->assertCount(15, $codes->unique());
        $this->assertTrue($codes->every(fn (string $code): bool => str_starts_with($code, 'VIP')));
        $this->assertSame(15, Coupon::query()->where('max_uses', 1)->count());
    }

    public function test_coupon_edit_page_shows_usage_history(): void
    {
        $coupon = Coupon::factory()->create();

        Livewire::test(EditCoupon::class, ['record' => $coupon->getRouteKey()])->assertOk();
        Livewire::test(ListCoupons::class)->assertCanSeeTableRecords([$coupon]);
    }

    public function test_buy_x_get_y_promotion_for_categories(): void
    {
        $category = Category::query()->create(['slug' => 'hijabs', 'name_ar' => 'طرح']);

        Livewire::test(CreatePromotion::class)
            ->fillForm([
                'name_ar' => 'اشتري 2 والثالثة مجاناً',
                'type' => 'buy_x_get_y',
                'buy_quantity' => 2,
                'get_quantity' => 1,
                'applies_to' => 'categories',
                'categories' => [$category->id],
                'priority' => 5,
                'is_active' => true,
                'combinable_with_coupons' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $promotion = Promotion::query()->firstOrFail();

        $this->assertSame(2, $promotion->buy_quantity);
        $this->assertFalse($promotion->combinable_with_coupons);
        $this->assertTrue($promotion->categories->contains($category));

        Livewire::test(ListPromotions::class)->assertCanSeeTableRecords([$promotion]);
    }

    public function test_flash_sale_needs_an_end_date(): void
    {
        Livewire::test(CreatePromotion::class)
            ->fillForm(['name_ar' => 'خاطف', 'type' => 'percent', 'value' => 20, 'applies_to' => 'all', 'is_flash_sale' => true])
            ->call('create')
            ->assertHasFormErrors(['ends_at']);
    }

    public function test_colors_in_use_cannot_be_deleted(): void
    {
        $used = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#000000']);
        $unused = Color::query()->create(['key' => 'white', 'name_ar' => 'أبيض', 'hex' => '#FFFFFF']);
        $product = Product::query()->create(['code' => 'P1', 'slug' => 'p1', 'name_ar' => 'عباية', 'price' => 300]);
        $product->variants()->create(['color_id' => $used->id, 'size_id' => Size::query()->create(['label' => 'M'])->id, 'sku' => 'P1-B-M']);

        Livewire::test(ManageColors::class)
            ->assertTableActionHidden('delete', $used)
            ->assertTableActionVisible('delete', $unused);
    }

    public function test_catalog_pages_render_and_category_slug_is_generated(): void
    {
        Storage::fake('public');

        Livewire::test(ManageSizes::class)->assertOk();
        Livewire::test(ManageFabrics::class)->assertOk();

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name_ar' => 'عبايات سوداء',
                'name_en' => 'Black Abayas',
                'hero_image' => UploadedFile::fake()->image('hero.jpg'),
            ])
            ->assertSchemaStateSet(['slug' => 'black-abayas'])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = Category::query()->where('slug', 'black-abayas')->firstOrFail();

        $this->assertSame('Black Abayas', $category->name_en);
        $this->assertNotNull($category->hero_image);
        Storage::disk('public')->assertExists($category->hero_image);
    }
}
