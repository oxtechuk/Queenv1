<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomSizeOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_size_order_saves_details_at_product_price_without_using_stock(): void
    {
        $variant = $this->createAbayaInBlack(stock: 0);

        $this->postJson('/api/orders', $this->orderPayload($variant->product, [
            'size' => OrderItem::CUSTOM_SIZE,
            'customDetails' => 'الطول 57، الصدر 100',
            'qty' => 2,
        ]))
            ->assertCreated()
            ->assertJsonPath('items.0.size', OrderItem::CUSTOM_SIZE)
            ->assertJsonPath('items.0.customDetails', 'الطول 57، الصدر 100')
            ->assertJsonPath('items.0.unitPrice', 450);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $variant->product_id,
            'variant_id' => null,
            'size' => OrderItem::CUSTOM_SIZE,
            'custom_details' => 'الطول 57، الصدر 100',
            'qty' => 2,
        ]);
        $this->assertSame(0, $variant->fresh()->stock);
    }

    public function test_custom_size_order_requires_details(): void
    {
        $variant = $this->createAbayaInBlack(stock: 5);

        $this->postJson('/api/orders', $this->orderPayload($variant->product, [
            'size' => OrderItem::CUSTOM_SIZE,
            'customDetails' => '',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.customDetails');
    }

    public function test_custom_size_order_rejects_a_color_the_product_is_not_sold_in(): void
    {
        $variant = $this->createAbayaInBlack(stock: 5);
        Color::query()->create(['key' => 'navy', 'name_ar' => 'كحلي', 'hex' => '#1C2541']);

        $this->postJson('/api/orders', $this->orderPayload($variant->product, [
            'color' => 'navy',
            'size' => OrderItem::CUSTOM_SIZE,
            'customDetails' => 'الطول 57',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0');

        $this->assertDatabaseCount('orders', 0);
    }

    private function createAbayaInBlack(int $stock): ProductVariant
    {
        $color = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414']);
        $size = Size::query()->create(['label' => 'M']);
        $product = Product::query()->create(['code' => 'T1', 'slug' => 't1', 'name_ar' => 'عباية', 'price' => 450]);

        return $product->variants()->create(['color_id' => $color->id, 'size_id' => $size->id, 'sku' => 'T1-B-M', 'stock' => $stock]);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function orderPayload(Product $product, array $item): array
    {
        return [
            'customer' => ['name' => 'مريم', 'phone' => '0501234567', 'city' => 'دبي', 'address' => 'جميرا', 'payment' => 'cod'],
            'items' => [['id' => $product->id, 'color' => 'black', 'qty' => 1, ...$item]],
        ];
    }
}
