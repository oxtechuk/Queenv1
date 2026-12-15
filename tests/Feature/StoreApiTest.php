<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingCity;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_categories_and_products_endpoints_match_frontend_contract(): void
    {
        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(10)
            ->assertJsonStructure([['slug', 'name', 'desc', 'color', 'image', 'heroImage']]);

        Category::query()->where('slug', 'embroidered')->update(['hero_image' => '/images/hero-1.jpg']);

        $embroidered = collect($this->getJson('/api/categories')->assertOk()->json())
            ->firstWhere('slug', 'embroidered');
        $this->assertSame('/images/hero-1.jpg', $embroidered['heroImage']);

        $this->getJson('/api/products?category=abayas&colors=green,black&perPage=5&page=1')
            ->assertOk()
            ->assertJsonStructure(['items', 'total', 'page', 'perPage', 'pages'])
            ->assertJsonPath('page', 1)
            ->assertJsonPath('perPage', 5);

        $this->getJson('/api/products/abaya-zain-embroidered')
            ->assertOk()
            ->assertJsonPath('code', 'QS101')
            ->assertJsonPath('compareAt', 520)
            ->assertJsonPath('trim', true)
            ->assertJsonStructure([
                'id', 'code', 'slug', 'name', 'categories', 'kind', 'fabric',
                'price', 'compareAt', 'colors', 'sizes', 'trim', 'rating',
                'reviews', 'isNew', 'stock', 'description', 'care', 'images', 'variants',
            ]);
    }

    public function test_special_categories_and_ids_filter(): void
    {
        $sale = $this->getJson('/api/products?category=sale&perPage=50')->assertOk()->json('items');
        $this->assertNotEmpty($sale);
        foreach ($sale as $item) {
            $this->assertGreaterThan($item['price'], $item['compareAt']);
        }

        $new = $this->getJson('/api/products?category=new&perPage=50')->assertOk()->json('items');
        $this->assertNotEmpty($new);
        foreach ($new as $item) {
            $this->assertTrue($item['isNew']);
        }

        $byIds = $this->getJson('/api/products?ids=1,4,9')->assertOk()->json('items');
        $this->assertCount(3, $byIds);
    }

    public function test_reviews_settings_menu_banners_colors_sizes_cities_and_coupons(): void
    {
        $this->getJson('/api/reviews')->assertOk()->assertJsonCount(4);
        $this->getJson('/api/products/abaya-zain-embroidered/reviews')->assertOk()->assertJsonCount(1);
        $this->getJson('/api/settings')->assertOk()->assertJsonPath('currency', 'د.إ')->assertJsonPath('freeShippingOver', 500);
        $this->getJson('/api/menu')->assertOk()->assertJsonPath('2.label', 'العباءات');
        $this->getJson('/api/banners')->assertOk()->assertJsonCount(2);
        $this->getJson('/api/colors')->assertOk()->assertJsonCount(9);
        $this->getJson('/api/sizes')->assertOk()->assertJsonCount(6);
        $this->getJson('/api/shipping/cities')
            ->assertOk()
            ->assertJsonCount(count(ShippingCity::uaeDefaults()))
            ->assertJsonFragment(['name' => 'دبي', 'country' => 'AE'])
            ->assertJsonFragment(['name' => 'أبوظبي', 'country' => 'AE']);

        $this->postJson('/api/coupons/validate', ['code' => 'QUEEN10', 'subtotal' => 778])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('discount', 77.8);
    }

    public function test_order_recalculates_prices_on_server_and_decrements_stock(): void
    {
        $product = Product::where('code', 'QS102')->firstOrFail();
        $variant = ProductVariant::where('product_id', $product->id)->where('stock', '>=', 2)->firstOrFail();
        $initialStock = $variant->stock;

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'سارة',
                'phone' => '0501234567',
                'email' => 'sara@example.com',
                'city' => 'الرياض',
                'address' => 'حي النرجس',
                'payment' => 'cod',
            ],
            'items' => [
                [
                    'id' => $product->id,
                    'price' => 1, // tampered client price must be ignored
                    'color' => ['key' => $variant->color->key],
                    'size' => $variant->size->label,
                    'qty' => 2,
                ],
            ],
            'couponCode' => 'QUEEN10',
        ]);

        // QS102 price = 249 * 2 = 498, 10% off = 49.80 -> 448.20 < 500 so Riyadh shipping 35 -> 483.20
        $response->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('total', 483.2);

        $this->assertEquals($initialStock - 2, $variant->fresh()->stock);

        $order = Order::query()->where('number', $response->json('id'))->firstOrFail();

        $this->assertDatabaseHas('coupon_usages', [
            'order_id' => $order->id,
            'coupon_id' => Coupon::query()->where('code', 'QUEEN10')->value('id'),
            'phone' => '0501234567',
            'discount' => 49.8,
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'field' => 'status',
            'from_value' => null,
            'to_value' => 'pending',
        ]);
    }

    public function test_newsletter_and_customer_auth_flow(): void
    {
        $this->postJson('/api/newsletter', ['email' => 'news@example.com'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $reg = $this->postJson('/api/auth/register', [
            'name' => 'هند',
            'phone' => '0551112233',
            'email' => 'hind@example.com',
            'password' => 'secret123',
        ])->assertCreated();

        $token = $reg->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('name', 'هند');

        $this->withToken($token)->postJson('/api/me/wishlist', ['productId' => 1])
            ->assertOk()
            ->assertJsonPath('ids.0', 1);

        $this->withToken($token)->getJson('/api/me/wishlist')->assertOk()->assertJsonCount(1);
    }
}
