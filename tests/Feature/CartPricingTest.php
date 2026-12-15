<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Size;
use App\Services\CartPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartPricingTest extends TestCase
{
    use RefreshDatabase;

    protected CartPricing $pricing;

    protected Category $abayas;

    protected Product $abaya;

    protected Product $hijab;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricing = app(CartPricing::class);
        $this->abayas = Category::query()->create(['slug' => 'abayas', 'name_ar' => 'عبايات']);

        $this->abaya = $this->product('A1', 400);
        $this->abaya->categories()->attach($this->abayas);
        $this->hijab = $this->product('H1', 100);
    }

    protected function product(string $code, float $price, array $attributes = []): Product
    {
        return Product::query()->create([
            'code' => $code,
            'slug' => strtolower($code),
            'name_ar' => 'منتج '.$code,
            'price' => $price,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<int, int>  $quantities  product id => qty
     * @return list<array{product_id: int, category_ids: list<int>, unit_price: float, qty: int}>
     */
    protected function lines(array $quantities): array
    {
        return $this->pricing->linesFromItems(collect($quantities)
            ->map(fn (int $qty, int $id): array => ['id' => $id, 'qty' => $qty])
            ->values()
            ->all());
    }

    public function test_running_sale_price_is_charged_and_shown_in_the_api(): void
    {
        $this->abaya->update(['sale_price' => 320, 'sale_ends_at' => now()->addDay()]);

        $quote = $this->pricing->quote($this->lines([$this->abaya->id => 1]));
        $this->assertSame(320.0, $quote['subtotal']);

        $this->getJson('/api/products/a1')
            ->assertOk()
            ->assertJsonPath('price', 320)
            ->assertJsonPath('compareAt', 400);
    }

    public function test_category_promotion_only_discounts_eligible_lines_and_respects_cap(): void
    {
        $promotion = Promotion::factory()->create(['value' => 20, 'applies_to' => 'categories', 'max_discount' => 60]);
        $promotion->categories()->attach($this->abayas);

        $quote = $this->pricing->quote($this->lines([$this->abaya->id => 1, $this->hijab->id => 1]));

        $this->assertSame(500.0, $quote['subtotal']);
        $this->assertSame(60.0, $quote['promotion_discount']);
        $this->assertTrue($quote['promotion']->is($promotion));
    }

    public function test_higher_priority_promotion_wins_even_with_a_smaller_discount(): void
    {
        Promotion::factory()->create(['value' => 30, 'priority' => 0]);
        $priority = Promotion::factory()->create(['type' => 'fixed', 'value' => 50, 'priority' => 10]);

        $quote = $this->pricing->quote($this->lines([$this->abaya->id => 1]));

        $this->assertTrue($quote['promotion']->is($priority));
        $this->assertSame(50.0, $quote['promotion_discount']);
    }

    public function test_buy_two_get_one_makes_the_cheapest_unit_free(): void
    {
        Promotion::factory()->create(['type' => 'buy_x_get_y', 'value' => null, 'buy_quantity' => 2, 'get_quantity' => 1]);
        $mid = $this->product('M1', 200);

        $quote = $this->pricing->quote($this->lines([$this->abaya->id => 1, $mid->id => 1, $this->hijab->id => 1]));

        $this->assertSame(100.0, $quote['promotion_discount']);
    }

    public function test_promotion_below_minimum_subtotal_or_outside_window_is_ignored(): void
    {
        Promotion::factory()->create(['min_subtotal' => 1000]);
        Promotion::factory()->scheduled(now()->addDay()->toDateTimeString(), null)->create();

        $quote = $this->pricing->quote($this->lines([$this->abaya->id => 1]));

        $this->assertNull($quote['promotion']);
        $this->assertSame(0.0, $quote['discount']);
    }

    public function test_free_shipping_promotion_zeroes_shipping(): void
    {
        Promotion::factory()->create(['type' => 'free_shipping', 'value' => null]);

        $quote = $this->pricing->quote($this->lines([$this->hijab->id => 1]));

        $this->assertTrue($quote['free_shipping']);
        $this->assertSame(0.0, $quote['shipping']);
        $this->assertSame(100.0, $quote['total']);
    }

    public function test_coupon_is_applied_after_the_promotion(): void
    {
        Promotion::factory()->create(['value' => 10]);
        Coupon::factory()->create(['code' => 'EXTRA10', 'value' => 10]);

        $quote = $this->pricing->quote($this->lines([$this->abaya->id => 1]), 'EXTRA10');

        $this->assertSame(40.0, $quote['promotion_discount']);
        $this->assertSame(36.0, $quote['coupon_discount']);
        $this->assertSame(76.0, $quote['discount']);
    }

    public function test_non_combinable_promotion_rejects_coupons(): void
    {
        Promotion::factory()->create(['combinable_with_coupons' => false]);
        Coupon::factory()->create(['code' => 'EXTRA10']);

        $quote = $this->pricing->quote($this->lines([$this->abaya->id => 1]), 'EXTRA10');

        $this->assertFalse($quote['coupon']['valid']);
        $this->assertSame(0.0, $quote['coupon_discount']);
    }

    public function test_coupon_max_discount_caps_percentage(): void
    {
        Coupon::factory()->create(['code' => 'BIG50', 'value' => 50, 'max_discount' => 75]);

        $result = $this->pricing->validateCoupon('BIG50', 400);

        $this->assertSame(75.0, $result['discount']);
    }

    public function test_product_scoped_coupon_needs_items_and_matching_products(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'HIJAB', 'value' => 50, 'applies_to' => 'products']);
        $coupon->products()->attach($this->hijab);

        $this->assertFalse($this->pricing->validateCoupon('HIJAB', 500)['valid']);
        $this->assertFalse($this->pricing->validateCoupon('HIJAB', 400, $this->lines([$this->abaya->id => 1]))['valid']);

        $result = $this->pricing->validateCoupon('HIJAB', 500, $this->lines([$this->abaya->id => 1, $this->hijab->id => 1]));
        $this->assertTrue($result['valid']);
        $this->assertSame(50.0, $result['discount']);
    }

    public function test_first_order_only_coupon_rejects_returning_customers(): void
    {
        Coupon::factory()->create(['code' => 'WELCOME', 'first_order_only' => true]);
        Order::factory()->create(['phone' => '0500000001']);

        $this->assertFalse($this->pricing->validateCoupon('WELCOME', 400, phone: '0500000001')['valid']);
        $this->assertTrue($this->pricing->validateCoupon('WELCOME', 400, phone: '0500000002')['valid']);
    }

    public function test_per_customer_limit_counts_previous_uses_by_phone(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'per_customer_limit' => 1]);
        CouponUsage::factory()->create(['coupon_id' => $coupon->id, 'phone' => '0500000001']);

        $this->assertFalse($this->pricing->validateCoupon('ONCE', 400, phone: '0500000001')['valid']);
        $this->assertTrue($this->pricing->validateCoupon('ONCE', 400, phone: '0500000002')['valid']);
    }

    public function test_free_shipping_coupon(): void
    {
        Coupon::factory()->freeShipping()->create(['code' => 'SHIPFREE']);

        $quote = $this->pricing->quote($this->lines([$this->hijab->id => 1]), 'SHIPFREE');

        $this->assertTrue($quote['coupon']['valid']);
        $this->assertSame(0.0, $quote['shipping']);
    }

    public function test_checkout_records_promotion_and_coupon_split(): void
    {
        $promotion = Promotion::factory()->create(['value' => 10]);
        Coupon::factory()->fixed(20)->create(['code' => 'TWENTY']);
        $variant = $this->abaya->variants()->create([
            'color_id' => Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#000000'])->id,
            'size_id' => Size::query()->create(['label' => 'M'])->id,
            'sku' => 'A1-BLACK-M',
            'stock' => 5,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer' => ['name' => 'سارة', 'phone' => '0501234567', 'city' => 'الرياض', 'address' => 'حي النرجس', 'payment' => 'cod'],
            'items' => [['id' => $this->abaya->id, 'color' => 'black', 'size' => 'M', 'qty' => 1]],
            'couponCode' => 'TWENTY',
        ])->assertCreated();

        $order = Order::query()->where('number', $response->json('id'))->firstOrFail();

        $this->assertTrue($order->promotion->is($promotion));
        $this->assertSame(40.0, $order->promotion_discount);
        $this->assertSame(20.0, $order->coupon_discount);
        $this->assertSame(60.0, $order->discount);
        $this->assertSame(4, $variant->fresh()->stock);
    }

    public function test_cart_quote_and_promotions_endpoints(): void
    {
        Promotion::factory()->create(['name_ar' => 'عرض الشتاء', 'badge_en' => 'Winter', 'value' => 10, 'is_flash_sale' => true]);
        Promotion::factory()->inactive()->create();

        $this->postJson('/api/cart/quote', ['items' => [['id' => $this->hijab->id, 'qty' => 2]]])
            ->assertOk()
            ->assertJsonPath('subtotal', 200)
            ->assertJsonPath('promotion.discount', 20)
            ->assertJsonPath('promotion.name.ar', 'عرض الشتاء');

        $this->getJson('/api/promotions')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.badge.en', 'Winter')
            ->assertJsonPath('0.isFlashSale', true);
    }
}
