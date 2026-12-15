<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSaleAndPromotionScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function product(array $attributes = []): Product
    {
        return new Product(['price' => 500, ...$attributes]);
    }

    public function test_product_is_on_sale_only_inside_its_window(): void
    {
        $this->travelTo('2026-12-10 12:00:00');

        $this->assertTrue($this->product(['sale_price' => 400])->isOnSale());
        $this->assertTrue($this->product([
            'sale_price' => 400,
            'sale_starts_at' => '2026-12-01',
            'sale_ends_at' => '2026-12-31',
        ])->isOnSale());
        $this->assertFalse($this->product(['sale_price' => 400, 'sale_starts_at' => '2026-12-11'])->isOnSale());
        $this->assertFalse($this->product(['sale_price' => 400, 'sale_ends_at' => '2026-12-09'])->isOnSale());
    }

    public function test_sale_price_that_is_missing_or_not_lower_is_ignored(): void
    {
        $this->assertFalse($this->product()->isOnSale());
        $this->assertFalse($this->product(['sale_price' => 500])->isOnSale());
        $this->assertFalse($this->product(['sale_price' => 650])->isOnSale());
    }

    public function test_running_scope_returns_only_active_promotions_in_window(): void
    {
        $this->travelTo('2026-12-10 12:00:00');

        $open = Promotion::factory()->create();
        $current = Promotion::factory()->scheduled('2026-12-01', '2026-12-31')->create();
        Promotion::factory()->scheduled('2026-12-11', null)->create();
        Promotion::factory()->scheduled(null, '2026-12-09')->create();
        Promotion::factory()->inactive()->create();

        $this->assertEqualsCanonicalizing(
            [$open->id, $current->id],
            Promotion::query()->running()->pluck('id')->all(),
        );
    }
}
