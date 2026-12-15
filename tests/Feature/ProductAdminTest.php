<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\User;
use App\Services\ProductVariantGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProductAdminTest extends TestCase
{
    use RefreshDatabase;

    protected Color $green;

    protected Color $black;

    protected Size $small;

    protected Size $medium;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->staff()->create());

        $this->green = Color::query()->create(['key' => 'green', 'name_ar' => 'أخضر', 'name_en' => 'Green', 'hex' => '#173D35']);
        $this->black = Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#111111']);
        $this->small = Size::query()->create(['label' => 'S']);
        $this->medium = Size::query()->create(['label' => 'M']);
    }

    protected function product(array $attributes = []): Product
    {
        return Product::query()->create([
            'code' => 'QS900',
            'slug' => 'qs900',
            'name_ar' => 'عباية زين',
            'price' => 500,
            ...$attributes,
        ]);
    }

    public function test_list_renders_in_table_and_card_views(): void
    {
        $product = $this->product(['name_en' => 'Zain Abaya']);

        Livewire::test(ListProducts::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$product]);

        Livewire::withQueryParams(['display' => 'grid'])
            ->test(ListProducts::class)
            ->assertSet('displayMode', 'grid')
            ->assertCanSeeTableRecords([$product]);
    }

    public function test_unknown_display_mode_falls_back_to_table(): void
    {
        Livewire::withQueryParams(['display' => 'carousel'])
            ->test(ListProducts::class)
            ->assertSet('displayMode', 'table');
    }

    public function test_stock_filter_separates_out_low_and_in_stock_products(): void
    {
        $out = $this->product(['code' => 'OUT', 'slug' => 'out']);
        $low = $this->product(['code' => 'LOW', 'slug' => 'low']);
        $in = $this->product(['code' => 'IN', 'slug' => 'in']);

        $out->variants()->create(['color_id' => $this->green->id, 'size_id' => $this->small->id, 'sku' => 'OUT-1', 'stock' => 0]);
        $low->variants()->create(['color_id' => $this->green->id, 'size_id' => $this->small->id, 'sku' => 'LOW-1', 'stock' => Product::LOW_STOCK_THRESHOLD]);
        $in->variants()->create(['color_id' => $this->green->id, 'size_id' => $this->small->id, 'sku' => 'IN-1', 'stock' => Product::LOW_STOCK_THRESHOLD + 1]);

        Livewire::test(ListProducts::class)
            ->filterTable('stock', 'out')
            ->assertCanSeeTableRecords([$out])
            ->assertCanNotSeeTableRecords([$low, $in])
            ->filterTable('stock', 'low')
            ->assertCanSeeTableRecords([$low])
            ->assertCanNotSeeTableRecords([$out, $in])
            ->filterTable('stock', 'in')
            ->assertCanSeeTableRecords([$in])
            ->assertCanNotSeeTableRecords([$out, $low]);
    }

    public function test_on_sale_filter_only_shows_products_with_a_running_sale(): void
    {
        $running = $this->product(['code' => 'A', 'slug' => 'a', 'sale_price' => 400]);
        $expired = $this->product(['code' => 'B', 'slug' => 'b', 'sale_price' => 400, 'sale_ends_at' => now()->subDay()]);
        $none = $this->product(['code' => 'C', 'slug' => 'c']);

        Livewire::test(ListProducts::class)
            ->filterTable('on_sale', true)
            ->assertCanSeeTableRecords([$running])
            ->assertCanNotSeeTableRecords([$expired, $none]);
    }

    public function test_bulk_status_change_updates_selected_products(): void
    {
        $first = $this->product(['code' => 'A', 'slug' => 'a']);
        $second = $this->product(['code' => 'B', 'slug' => 'b']);

        Livewire::test(ListProducts::class)
            ->callTableBulkAction('changeStatus', [$first, $second], data: ['status' => 'archived'])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame(['archived', 'archived'], Product::query()->orderBy('id')->pluck('status')->all());
    }

    public function test_creating_a_product_stores_images_and_generates_variants(): void
    {
        Storage::fake('public');

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'code' => 'QS777',
                'name_ar' => 'عباية ليل',
                'name_en' => 'Layl Abaya',
                'price' => 650,
                'kind' => 'abaya',
                'status' => 'active',
                'new_images' => [
                    UploadedFile::fake()->image('front.jpg'),
                    UploadedFile::fake()->image('back.jpg'),
                ],
                'generator_colors' => [$this->green->id, $this->black->id],
                'generator_sizes' => [$this->small->id, $this->medium->id],
                'generator_stock' => 4,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('code', 'QS777')->firstOrFail();

        $this->assertSame('layl-abaya', $product->slug);
        $this->assertSame(['front', 'other'], $product->images()->pluck('type')->all());
        Storage::disk('public')->assertExists($product->images()->first()->path);
        $this->assertSame(4, $product->variants()->count());
        $this->assertSame(16, (int) $product->variants()->sum('stock'));
    }

    public function test_slug_falls_back_to_code_and_stays_unique(): void
    {
        $this->product(['code' => 'OLD', 'slug' => 'qs555']);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'code' => 'QS555',
                'name_ar' => 'طرحة',
                'price' => 120,
                'kind' => 'hijab',
                'status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('qs555-2', Product::query()->where('code', 'QS555')->value('slug'));
    }

    public function test_sale_price_must_be_lower_than_price(): void
    {
        $product = $this->product();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['sale_price' => 500])
            ->call('save')
            ->assertHasFormErrors(['sale_price']);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['sale_price' => 450])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(450.0, $product->fresh()->sale_price);
    }

    public function test_sale_window_cannot_end_before_it_starts(): void
    {
        $product = $this->product();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'sale_price' => 450,
                'sale_starts_at' => '2026-12-20 10:00',
                'sale_ends_at' => '2026-12-10 10:00',
            ])
            ->call('save')
            ->assertHasFormErrors(['sale_ends_at']);
    }

    public function test_variant_generator_skips_existing_combinations_and_keeps_skus_unique(): void
    {
        $product = $this->product();
        $product->variants()->create(['color_id' => $this->green->id, 'size_id' => $this->small->id, 'sku' => 'QS900-GREEN-S', 'stock' => 9]);

        $created = app(ProductVariantGenerator::class)->generate(
            $product,
            [$this->green->id, $this->black->id],
            [$this->small->id, $this->medium->id],
            2,
        );

        $this->assertSame(3, $created);
        $this->assertSame(9, $product->variants()->where('sku', 'QS900-GREEN-S')->value('stock'));
        $this->assertSame(4, $product->variants()->distinct()->count('sku'));
    }

    public function test_generate_variants_action_on_edit_page(): void
    {
        $product = $this->product();

        Livewire::test(VariantsRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass' => EditProduct::class,
        ])
            ->callTableAction('generateVariants', data: [
                'colors' => [$this->black->id],
                'sizes' => [$this->small->id, $this->medium->id],
                'stock' => 3,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(2, $product->variants()->where('color_id', $this->black->id)->count());
    }

    public function test_deleting_an_uploaded_image_removes_the_file_but_keeps_external_ones(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/a.jpg', 'x');

        $product = $this->product();
        $uploaded = $product->images()->create(['path' => 'products/a.jpg']);
        $external = $product->images()->create(['path' => '/images/products/b.jpg']);

        $uploaded->delete();
        $external->delete();

        Storage::disk('public')->assertMissing('products/a.jpg');
    }
}
