<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogPhotosSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogPhotosSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(DemoSeeder::class);
    }

    public function test_every_listed_photo_exists_and_products_are_complete(): void
    {
        foreach (CatalogPhotosSeeder::products() as $data) {
            $this->assertFileExists(CatalogPhotosSeeder::PHOTO_DIRECTORY.'/'.$data['photo'].'.webp', $data['code']);
        }

        $this->seed(CatalogPhotosSeeder::class);

        $products = Product::query()->where('code', 'like', 'QS2%')->with(['images', 'variants', 'categories'])->get();

        $this->assertCount(22, $products);
        $products->each(function (Product $product): void {
            $this->assertSame('draft', $product->status, $product->code);
            $this->assertNotEmpty($product->name_en, $product->code);
            $this->assertCount(1, $product->images, $product->code);
            $this->assertNotEmpty($product->categories, $product->code);
            $this->assertNotEmpty($product->variants, $product->code);
            Storage::disk('public')->assertExists($product->images->first()->path);
        });

        $this->assertSame(1, Product::query()->where('code', 'QS214')->firstOrFail()->variants()->count());
    }

    public function test_drafts_stay_off_the_storefront_until_published(): void
    {
        $this->seed(CatalogPhotosSeeder::class);

        $this->getJson('/api/products/mint-pearl-batwing-abaya')->assertNotFound();

        Product::query()->where('code', 'QS201')->update(['status' => 'active']);

        $this->getJson('/api/products/mint-pearl-batwing-abaya')
            ->assertOk()
            ->assertJsonPath('price', 649)
            ->assertJsonPath('colors.0.key', 'mint');
    }

    public function test_categories_get_photos_but_keep_images_already_chosen(): void
    {
        Category::query()->where('slug', 'hijab')->update(['image' => 'categories/my-own-photo.jpg']);

        $this->seed(CatalogPhotosSeeder::class);

        foreach (array_keys(CatalogPhotosSeeder::CATEGORY_IMAGES) as $slug) {
            $image = Category::query()->where('slug', $slug)->value('image');

            $this->assertNotEmpty($image, $slug);
            if ($slug !== 'hijab') {
                Storage::disk('public')->assertExists($image);
            }
        }

        $this->assertSame('categories/my-own-photo.jpg', Category::query()->where('slug', 'hijab')->value('image'));
        $this->getJson('/api/categories')->assertOk()->assertJsonPath('0.image', fn (?string $url): bool => str_contains((string) $url, '/storage/categories/'));
    }

    public function test_running_it_again_keeps_edits_and_published_status(): void
    {
        $this->seed(CatalogPhotosSeeder::class);
        Product::query()->where('code', 'QS201')->update(['status' => 'active', 'price' => 555]);

        $this->seed(CatalogPhotosSeeder::class);

        $edited = Product::query()->where('code', 'QS201')->firstOrFail();
        $this->assertSame('active', $edited->status);
        $this->assertSame(555.0, $edited->price);

        $this->assertSame(22, Product::query()->where('code', 'like', 'QS2%')->count());
        $this->assertSame(1, Product::query()->where('code', 'QS201')->firstOrFail()->images()->count());
    }
}
