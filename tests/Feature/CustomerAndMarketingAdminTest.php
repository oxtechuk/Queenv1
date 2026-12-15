<?php

namespace Tests\Feature;

use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\Banner;
use App\Models\MenuItem;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerAndMarketingAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->staff()->create();
        $this->actingAs($this->admin);
    }

    protected function customerWithOrders(array $orders): User
    {
        $customer = User::factory()->create(['role' => 'customer']);

        foreach ($orders as $order) {
            Order::factory()->for($customer)->create($order);
        }

        return $customer;
    }

    public function test_customer_segments_match_between_query_and_model(): void
    {
        $this->travelTo('2026-12-01 12:00:00');

        $customers = [
            'prospect' => $this->customerWithOrders([]),
            'new' => $this->customerWithOrders([['total' => 400]]),
            'loyal' => $this->customerWithOrders([['total' => 400], ['total' => 500]]),
            'vip' => $this->customerWithOrders([['total' => 2000], ['total' => 1500]]),
            'inactive' => $this->customerWithOrders([['total' => 400, 'created_at' => now()->subDays(User::INACTIVE_AFTER_DAYS + 1)]]),
        ];
        $onlyCancelled = $this->customerWithOrders([['total' => 5000, 'status' => 'cancelled']]);

        $expected = array_map(fn (User $customer): array => [$customer->id], $customers);
        $expected['prospect'][] = $onlyCancelled->id;

        foreach ($expected as $segment => $ids) {
            $this->assertEqualsCanonicalizing($ids, User::query()->customers()->inSegment($segment)->pluck('id')->all(), "Query for {$segment}");

            foreach ($ids as $id) {
                $this->assertSame($segment, User::query()->withOrderStats()->find($id)->segment(), "Model for {$segment}");
            }
        }
    }

    public function test_cancelled_orders_do_not_count_toward_spend(): void
    {
        $customer = $this->customerWithOrders([['total' => 5000, 'status' => 'cancelled'], ['total' => 300]]);

        $withStats = User::query()->withOrderStats()->find($customer->id);

        $this->assertSame(1, $withStats->orders_count);
        $this->assertEquals(300, $withStats->total_spent);
    }

    public function test_customer_list_excludes_admins_and_filters_by_segment(): void
    {
        $vip = $this->customerWithOrders([['total' => 4000]]);
        $prospect = $this->customerWithOrders([]);

        Livewire::test(ListCustomers::class)
            ->assertCanSeeTableRecords([$vip, $prospect])
            ->assertCanNotSeeTableRecords([$this->admin])
            ->filterTable('segment', 'vip')
            ->assertCanSeeTableRecords([$vip])
            ->assertCanNotSeeTableRecords([$prospect]);
    }

    public function test_customer_page_renders_and_admins_are_not_reachable(): void
    {
        $customer = $this->customerWithOrders([['total' => 250]]);

        Livewire::test(ViewCustomer::class, ['record' => $customer->getRouteKey()])->assertOk();

        $this->get('/lunchlab/customers/'.$this->admin->id)->assertNotFound();
    }

    public function test_bulk_approval_updates_the_product_rating(): void
    {
        $product = Product::query()->create(['code' => 'R1', 'slug' => 'r1', 'name_ar' => 'عباية', 'price' => 300]);
        $reviews = collect([5, 3])->map(fn (int $rating): Review => Review::query()->create([
            'product_id' => $product->id,
            'name' => 'نورة',
            'rating' => $rating,
            'body' => 'جميلة',
        ]));

        Livewire::test(ListReviews::class)
            ->assertSet('activeTab', 'pending')
            ->callTableBulkAction('approve', $reviews)
            ->assertHasNoTableBulkActionErrors();

        $product->refresh();
        $this->assertSame(2, $product->reviews_count);
        $this->assertSame(4.0, $product->rating_avg);
    }

    public function test_reply_action_stores_reply_and_time(): void
    {
        $product = Product::query()->create(['code' => 'R2', 'slug' => 'r2', 'name_ar' => 'عباية', 'price' => 300]);
        $review = Review::query()->create(['product_id' => $product->id, 'name' => 'هند', 'rating' => 4, 'body' => 'رائعة']);

        Livewire::test(ListReviews::class)
            ->callTableAction('reply', $review, data: ['reply' => 'شكراً لك'])
            ->assertHasNoTableActionErrors();

        $review->refresh();
        $this->assertSame('شكراً لك', $review->reply);
        $this->assertNotNull($review->replied_at);
    }

    public function test_banner_visibility_state(): void
    {
        $this->travelTo('2026-12-10 12:00:00');

        $this->assertSame('live', (new Banner(['is_active' => true]))->visibilityState());
        $this->assertSame('off', (new Banner(['is_active' => false]))->visibilityState());
        $this->assertSame('scheduled', (new Banner(['is_active' => true, 'starts_at' => '2026-12-11']))->visibilityState());
        $this->assertSame('expired', (new Banner(['is_active' => true, 'ends_at' => '2026-12-09']))->visibilityState());
    }

    public function test_banners_api_exposes_bilingual_text(): void
    {
        Banner::query()->create([
            'image' => 'banners/a.jpg',
            'title_ar' => 'عبايات عصرية',
            'title_en' => 'Modern abayas',
            'cta_en' => 'Shop now',
            'is_active' => true,
        ]);

        $this->getJson('/api/banners')
            ->assertOk()
            ->assertJsonPath('0.title.ar', 'عبايات عصرية')
            ->assertJsonPath('0.title.en', 'Modern abayas')
            ->assertJsonPath('0.cta.en', 'Shop now');
    }

    public function test_banner_can_be_created_with_video_only_and_exposed_in_api(): void
    {
        Storage::fake('public');

        Livewire::test(CreateBanner::class)
            ->fillForm([
                'is_active' => true,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['image']);

        Livewire::test(CreateBanner::class)
            ->fillForm([
                'video' => UploadedFile::fake()->create('hero.mp4', 256, 'video/mp4'),
                'is_active' => true,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $banner = Banner::query()->firstOrFail();
        $this->assertNull($banner->image);
        $this->assertNotNull($banner->video);
        Storage::disk('public')->assertExists($banner->video);

        $response = $this->getJson('/api/banners')->assertOk();
        $this->assertNull($response->json('0.image'));
        $this->assertStringContainsString('/storage/', (string) $response->json('0.video'));
    }

    public function test_menu_link_can_be_added_under_a_parent(): void
    {
        $parent = MenuItem::query()->create(['label' => 'العباءات', 'url' => '/abayas']);

        Livewire::test(ManageMenuItems::class)
            ->callAction('create', data: [
                'parent_id' => $parent->id,
                'column_title' => 'حسب اللون',
                'label' => 'أسود',
                'url' => '/abayas?color=black',
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('menu_items', ['parent_id' => $parent->id, 'label' => 'أسود', 'column_title' => 'حسب اللون']);
    }

    public function test_newsletter_export_contains_only_active_subscribers_and_neutralises_formulas(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'a@example.com']);
        NewsletterSubscriber::query()->create(['email' => 'gone@example.com', 'unsubscribed_at' => now()]);
        NewsletterSubscriber::query()->create(['email' => '=cmd@example.com']);

        ob_start();
        ListNewsletterSubscribers::exportActiveSubscribers()->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringContainsString('a@example.com', $csv);
        $this->assertStringNotContainsString('gone@example.com', $csv);
        $this->assertStringContainsString("'=cmd@example.com", $csv);
    }

    public function test_newsletter_bulk_unsubscribe(): void
    {
        $subscriber = NewsletterSubscriber::query()->create(['email' => 'a@example.com']);

        Livewire::test(ListNewsletterSubscribers::class)
            ->callTableBulkAction('unsubscribe', [$subscriber])
            ->assertHasNoTableBulkActionErrors();

        $this->assertNotNull($subscriber->fresh()->unsubscribed_at);
    }
}
