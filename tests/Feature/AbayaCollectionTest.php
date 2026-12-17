<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\AbayaCollectionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbayaCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_collection_seeder_configures_abayas_sizes_care_coupon_and_fixed_shipping(): void
    {
        Storage::fake('public');

        Product::query()->create(['code' => 'OLD1', 'slug' => 'old-1', 'name_ar' => 'قديم', 'price' => 300]);

        $this->seed(AbayaCollectionSeeder::class);

        $this->assertDatabaseMissing('products', ['code' => 'OLD1']);
        Storage::disk('public')->assertExists('products/collection/burgundy-1.jpg');
        Storage::disk('public')->assertExists('products/collection/navy-beaded-5.jpg');
        Storage::disk('public')->assertExists('products/collection/lilac-lace-1.jpg');
        Storage::disk('public')->assertExists('products/collection/camel-trench-1.jpg');

        $products = $this->getJson('/api/products?perPage=20')->assertOk()->json('items');
        $this->assertCount(13, $products);

        foreach ($products as $item) {
            $this->assertSame(500.0, (float) $item['price']);
            $this->assertNull($item['compareAt']);
            $this->assertSame(['52', '54', '56', '58', '60'], $item['sizes']);
            $this->assertNotEmpty($item['care']);
            $this->assertNotEmpty($item['images']);
        }

        $this->getJson('/api/sizes')
            ->assertOk()
            ->assertExactJson(['52', '54', '56', '58', '60']);

        $this->postJson('/api/coupons/validate', ['code' => 'QUEEN10', 'subtotal' => 500])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('discount', 50);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('defaultShippingRate', 20)
            ->assertJsonPath('freeShippingOver', 0)
            ->assertJsonPath('whatsapp', '971506130103')
            ->assertJsonPath('phone', '+971 50 613 0103')
            ->assertJsonPath('social.instagram', 'https://www.instagram.com/queen99991114');

        $this->getJson('/api/reviews')
            ->assertOk()
            ->assertJsonCount(8);

        $categories = $this->getJson('/api/categories')->assertOk()->json();
        $this->assertCount(10, $categories);
        foreach ($categories as $category) {
            $this->assertNotEmpty($category['image'], "Missing image for category {$category['slug']}");
            $this->assertStringContainsString('/storage/products/catalog/', (string) $category['image']);
        }
        Storage::disk('public')->assertExists('products/catalog/burgundy-rose-embroidered-abaya.webp');

        $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'مريم',
                'phone' => '0501234567',
                'city' => 'دبي',
                'address' => 'جميرا',
                'payment' => 'cod',
            ],
            'items' => [
                [
                    'id' => $products[0]['id'],
                    'color' => ['key' => $products[0]['colors'][0]['key']],
                    'size' => '54',
                    'qty' => 1,
                ],
            ],
            'couponCode' => 'QUEEN10',
        ])
            ->assertCreated()
            ->assertJsonPath('total', 470);
    }
}
