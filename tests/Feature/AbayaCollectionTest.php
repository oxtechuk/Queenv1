<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use Database\Seeders\AbayaCollectionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbayaCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_collection_seeder_configures_abayas_sizes_care_coupon_and_uae_gcc_shipping(): void
    {
        Storage::fake('public');

        Product::query()->create(['code' => 'QS301', 'slug' => 'burgundy-jacquard-abaya', 'name_ar' => 'سعر مخصص', 'price' => 650]);

        $this->seed(AbayaCollectionSeeder::class);

        // Pre-existing edited product prices and titles must never be overwritten.
        $this->assertSame(650.0, (float) Product::query()->where('code', 'QS301')->value('price'));
        Storage::disk('public')->assertExists('products/collection/navy-beaded-5.jpg');
        Storage::disk('public')->assertExists('products/collection/lilac-lace-1.jpg');
        Storage::disk('public')->assertExists('products/collection/camel-trench-1.jpg');

        $products = $this->getJson('/api/products?perPage=20')->assertOk()->json('items');
        $this->assertCount(13, $products);

        $seededItem = collect($products)->firstWhere('code', 'QS302');
        $this->assertSame(500.0, (float) $seededItem['price']);
        $this->assertNull($seededItem['compareAt']);
        $this->assertSame(['S', 'M', 'L', 'XL', 'XXL', '52', '54', '56', '58', '60'], $seededItem['sizes']);
        $this->assertNotEmpty($seededItem['care']);
        $this->assertNotEmpty($seededItem['images']);

        $this->getJson('/api/sizes')
            ->assertOk()
            ->assertExactJson(['S', 'M', 'L', 'XL', 'XXL', '52', '54', '56', '58', '60']);

        $this->postJson('/api/coupons/validate', ['code' => 'QUEEN10', 'subtotal' => 500])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('discount', 50);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('defaultShippingRate', 35)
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

        $item = [
            'id' => $seededItem['id'],
            'color' => ['key' => $seededItem['colors'][0]['key']],
            'size' => 'M',
            'qty' => 1,
        ];

        // UAE standard city: 35 AED
        $this->postJson('/api/cart/quote', ['items' => [$item], 'city' => 'دبي'])
            ->assertOk()
            ->assertJsonPath('shipping', 35);

        // UAE Western Region & remote Al Ain: 50 AED
        $this->postJson('/api/cart/quote', ['items' => [$item], 'city' => 'الرويس'])
            ->assertOk()
            ->assertJsonPath('shipping', 50);

        $this->postJson('/api/cart/quote', ['items' => [$item], 'city' => 'المناطق البعيدة من العين (الهير / سويحان / القوع / الوقن)'])
            ->assertOk()
            ->assertJsonPath('shipping', 50);

        // GCC Land: 75 AED <= 1 kg, +25 AED per extra kg (3 abayas ~= 2 kg => 100 AED)
        $this->postJson('/api/cart/quote', ['items' => [$item], 'city' => 'السعودية — شحن بري (5-7 أيام)'])
            ->assertOk()
            ->assertJsonPath('shipping', 75);
        $this->postJson('/api/cart/quote', ['items' => [[...$item, 'qty' => 3]], 'city' => 'السعودية — شحن بري (5-7 أيام)'])
            ->assertOk()
            ->assertJsonPath('shipping', 100);

        // GCC Air: 90 AED <= 1 kg, +55 AED per extra kg (3 abayas ~= 2 kg => 145 AED)
        $this->postJson('/api/cart/quote', ['items' => [$item], 'city' => 'السعودية — شحن جوي (3-5 أيام)'])
            ->assertOk()
            ->assertJsonPath('shipping', 90);
        $this->postJson('/api/cart/quote', ['items' => [[...$item, 'qty' => 3]], 'city' => 'السعودية — شحن جوي (3-5 أيام)'])
            ->assertOk()
            ->assertJsonPath('shipping', 145);

        $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'مريم',
                'phone' => '0501234567',
                'city' => 'دبي',
                'address' => 'جميرا',
                'payment' => 'cod',
            ],
            'items' => [$item],
            'couponCode' => 'QUEEN10',
        ])
            ->assertCreated()
            ->assertJsonPath('total', 485);
    }

    public function test_attaching_abaya_sizes_adds_only_missing_variants_and_keeps_existing_ones(): void
    {
        $color = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414']);
        $numericSize = Size::query()->create(['label' => '54', 'sort_order' => 99]);
        $product = Product::query()->create(['code' => 'T1', 'slug' => 't1', 'name_ar' => 'عباية', 'kind' => 'abaya', 'price' => 650]);
        $variant = $product->variants()->create(['color_id' => $color->id, 'size_id' => $numericSize->id, 'sku' => 'T1-B-54', 'stock' => 3, 'price_override' => 700]);

        $created = AbayaCollectionSeeder::attachAbayaSizesToProducts();

        $this->assertSame(9, $created);
        $this->getJson('/api/sizes')
            ->assertOk()
            ->assertExactJson(['S', 'M', 'L', 'XL', 'XXL', '52', '54', '56', '58', '60']);
        $this->assertSame(
            ['S', 'M', 'L', 'XL', 'XXL', '52', '54', '56', '58', '60'],
            $this->getJson('/api/products/t1')->assertOk()->json('sizes')
        );
        $this->assertSame(['size_id' => $numericSize->id, 'stock' => 3, 'price_override' => 700.0], $variant->fresh()->only('size_id', 'stock', 'price_override'));
        $this->assertSame(650.0, (float) $product->fresh()->price);
    }

    public function test_attaching_abaya_sizes_skips_hijabs(): void
    {
        $color = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414']);
        $oneSize = Size::query()->create(['label' => 'مقاس واحد']);
        $hijab = Product::query()->create(['code' => 'H1', 'slug' => 'h1', 'name_ar' => 'شيلة', 'kind' => 'hijab', 'price' => 100]);
        $hijab->variants()->create(['color_id' => $color->id, 'size_id' => $oneSize->id, 'sku' => 'H1-B-ONE']);

        AbayaCollectionSeeder::attachAbayaSizesToProducts();

        $this->assertSame(1, $hijab->variants()->count());
    }
}
