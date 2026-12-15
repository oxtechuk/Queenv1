<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\VideoReel;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoReelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_parses_instagram_youtube_and_direct_video_urls(): void
    {
        $yt = VideoReel::parseVideoUrl('https://www.youtube.com/shorts/abc123XYZ');
        $this->assertSame('youtube', $yt['sourceType']);
        $this->assertStringContainsString('youtube.com/embed/abc123XYZ', $yt['embedUrl']);

        $ig = VideoReel::parseVideoUrl('https://www.instagram.com/reel/C8xYz123Abc/?igsh=foo');
        $this->assertSame('instagram', $ig['sourceType']);
        $this->assertSame('https://www.instagram.com/reel/C8xYz123Abc/embed/', $ig['embedUrl']);

        $mp4 = VideoReel::parseVideoUrl('https://cdn.example.com/abaya-showcase.mp4');
        $this->assertSame('file', $mp4['sourceType']);
        $this->assertSame('https://cdn.example.com/abaya-showcase.mp4', $mp4['videoUrl']);
    }

    public function test_reels_endpoint_returns_active_reels_with_linked_product(): void
    {
        $product = Product::query()->where('code', 'QS101')->firstOrFail();

        VideoReel::query()->create([
            'product_id' => $product->id,
            'title_ar' => 'إطلالة زين',
            'video_url' => 'https://www.instagram.com/reel/DemoReel99/',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        VideoReel::query()->create([
            'title_ar' => 'مخفي',
            'video_url' => 'https://youtu.be/Hidden123',
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $this->getJson('/api/reels')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.sourceType', 'instagram')
            ->assertJsonPath('0.embedUrl', 'https://www.instagram.com/reel/DemoReel99/embed/')
            ->assertJsonPath('0.product.slug', $product->slug)
            ->assertJsonPath('0.product.price', 389)
            ->assertJsonPath('0.product.compareAt', 520);
    }

    public function test_admin_can_access_video_reels_panel_pages(): void
    {
        $admin = User::query()->where('email', 'admin@queensouhaila.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/lunchlab/video-reels')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/lunchlab/video-reels/create')
            ->assertOk();
    }
}
