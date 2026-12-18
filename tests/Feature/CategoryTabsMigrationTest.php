<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTabsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_the_new_tabs_without_touching_existing_products_or_images(): void
    {
        $this->seed(DemoSeeder::class);

        $daily = Category::query()->where('slug', 'daily')->firstOrFail();
        $daily->update(['name_ar' => 'إطلالات يومية', 'image' => 'categories/custom-daily.jpg']);
        $dailyProductIds = $daily->products()->pluck('products.id')->sort()->values()->all();
        $this->assertNotEmpty($dailyProductIds);

        $migration = require database_path('migrations/2026_12_18_203857_add_abaya_type_and_caftan_categories.php');
        $migration->up();

        $daily->refresh();
        $this->assertSame('عبايات يومية', $daily->name_ar);
        $this->assertSame('categories/custom-daily.jpg', $daily->image);
        $this->assertSame($dailyProductIds, $daily->products()->pluck('products.id')->sort()->values()->all());

        $this->assertSame('عبايات رسمية', Category::query()->where('slug', 'formal')->value('name_ar'));

        $caftans = Category::query()->where('slug', 'moroccan-caftans')->firstOrFail();
        $this->assertSame('قفاطين مغربية', $caftans->name_ar);
        $this->assertTrue($caftans->is_active);
        $this->assertSame(0, $caftans->products()->count());

        $this->getJson('/api/products?category=moroccan-caftans')->assertOk()->assertJsonCount(0, 'items');
    }
}
