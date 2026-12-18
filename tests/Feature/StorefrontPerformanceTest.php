<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_optimizer_generates_smaller_webp_and_resolves_to_webp_url(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        Storage::fake('public');

        $im = imagecreatetruecolor(1200, 1600);
        $bg = imagecolorallocate($im, 110, 40, 50);
        imagefill($im, 0, 0, $bg);
        ob_start();
        imagepng($im, null, 0);
        $rawPng = ob_get_clean();
        imagedestroy($im);

        $relPath = 'categories/sample-photo.png';
        Storage::disk('public')->put($relPath, $rawPng);

        $result = ImageOptimizer::optimizePublicDiskPath($relPath, true);

        $this->assertTrue($result['saved']);
        $this->assertSame('categories/sample-photo.webp', $result['outputPath']);
        $this->assertLessThan($result['beforeBytes'], $result['afterBytes']);
        Storage::disk('public')->assertExists('categories/sample-photo.webp');

        $resolved = Banner::resolveUrl($relPath);
        $this->assertStringEndsWith('/storage/categories/sample-photo.webp', (string) $resolved);

        $product = Product::query()->create([
            'code' => 'QS999',
            'slug' => 'test-perf-abaya',
            'name_ar' => 'عباية اختبار',
            'price' => 500,
            'status' => 'active',
        ]);
        $img = ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => $relPath,
            'type' => 'front',
            'sort_order' => 0,
        ]);

        $this->assertStringEndsWith('/storage/categories/sample-photo.webp', $img->url);
    }

    public function test_storefront_root_injects_bootstrap_json_and_lcp_preload(): void
    {
        Category::query()->create([
            'slug' => 'new',
            'name_ar' => 'وصل حديثاً',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Banner::query()->create([
            'image' => '/images/hero-1.jpg',
            'alt' => 'Hero Banner',
            'link' => '/collections/new',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $res = $this->get('/')->assertOk();
        $html = $res->getContent();

        $this->assertStringContainsString('window.__BOOTSTRAP__=', $html);
        $this->assertStringContainsString('rel="preload" as="image" fetchpriority="high"', $html);
        $this->assertStringContainsString('/images/hero-1.jpg', $html);
    }
}
