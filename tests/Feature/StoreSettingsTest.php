<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageStore;
use App\Mail\NewOrderAdminMail;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Size;
use App\Models\User;
use App\Services\MailSettings;
use App\Services\StoreSettings;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_settings_keeps_keys_the_panel_does_not_manage(): void
    {
        Setting::query()->create(['key' => 'store', 'value' => ['name' => 'قديم', 'legacyFlag' => true]]);
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(ManageStore::class)
            ->fillForm([
                'name' => 'كوين سهيلة',
                'currency' => 'د.إ',
                'whatsapp' => '966512345678',
                'announcements' => ['شحن مجاني فوق 500'],
                'defaultShippingRate' => 30,
                'freeShippingOver' => 600,
                'paymentMethods' => ['card', 'cod'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $stored = Setting::getValue('store');

        $this->assertSame('كوين سهيلة', $stored['name']);
        $this->assertTrue($stored['legacyFlag']);
        $this->assertSame(['شحن مجاني فوق 500'], $stored['announcements']);
        $this->assertEquals(600, $stored['freeShippingOver']);
        $this->assertSame(['card', 'cod'], $stored['paymentMethods']);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('freeShippingOver', 600)
            ->assertJsonPath('paymentMethods', ['card', 'cod']);
    }

    public function test_at_least_one_payment_method_is_required(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(ManageStore::class)
            ->fillForm(['paymentMethods' => []])
            ->call('save')
            ->assertHasFormErrors(['paymentMethods']);
    }

    public function test_checkout_rejects_a_disabled_payment_method(): void
    {
        StoreSettings::save(['paymentMethods' => ['card']]);
        $product = Product::query()->create(['code' => 'A1', 'slug' => 'a1', 'name_ar' => 'عباية', 'price' => 300]);
        $product->variants()->create([
            'color_id' => Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#000000'])->id,
            'size_id' => Size::query()->create(['label' => 'M'])->id,
            'sku' => 'A1-B-M',
            'stock' => 5,
        ]);

        $this->postJson('/api/orders', [
            'customer' => ['name' => 'سارة', 'phone' => '0501234567', 'city' => 'الرياض', 'address' => 'حي النرجس', 'payment' => 'cod'],
            'items' => [['id' => $product->id, 'color' => 'black', 'size' => 'M', 'qty' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('customer.payment');
    }

    public function test_view_only_staff_see_settings_but_cannot_save(): void
    {
        $role = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $role->givePermissionTo('settings.view');
        $this->actingAs(User::factory()->staff('viewer')->create());

        $this->get(ManageStore::getUrl())->assertOk();

        Livewire::test(ManageStore::class)
            ->call('save')
            ->assertForbidden();
    }

    public function test_raw_settings_screen_is_for_super_admins_only(): void
    {
        $this->actingAs(User::factory()->staff('store_manager')->create());
        $this->get('/lunchlab/settings')->assertForbidden();

        $this->actingAs(User::factory()->staff()->create());
        $this->get('/lunchlab/settings')->assertOk();
    }

    public function test_demo_seeder_admin_can_enter_the_panel(): void
    {
        $this->seed(DemoSeeder::class);

        $admin = User::query()->where('email', 'admin@queensouhaila.com')->firstOrFail();

        $this->assertTrue($admin->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_header_logos_can_be_uploaded_and_exposed_in_settings_api(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(ManageStore::class)
            ->fillForm([
                'name' => 'كوين سهيلة',
                'currency' => 'د.إ',
                'logo' => UploadedFile::fake()->image('logo.png'),
                'logoTransparent' => UploadedFile::fake()->image('logo-light.png'),
                'logoFooter' => UploadedFile::fake()->image('logo-footer.png'),
                'logoAdminSidebar' => UploadedFile::fake()->image('logo-sidebar.png'),
                'logoAdminLogin' => UploadedFile::fake()->image('logo-login.png'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $stored = Setting::getValue('store');
        foreach (['logo', 'logoTransparent', 'logoFooter', 'logoAdminSidebar', 'logoAdminLogin'] as $key) {
            $this->assertNotEmpty($stored[$key], "Missing stored {$key}");
            Storage::disk('public')->assertExists($stored[$key]);
        }

        $response = $this->getJson('/api/settings')->assertOk();
        foreach (['logo', 'logoTransparent', 'logoFooter', 'logoAdminSidebar', 'logoAdminLogin'] as $key) {
            $this->assertStringContainsString('/storage/', (string) $response->json($key));
        }

        $this->get('/lunchlab')
            ->assertOk()
            ->assertSee(pathinfo($stored['logoAdminSidebar'], PATHINFO_FILENAME));

        auth()->logout();

        $this->get('/lunchlab/login')
            ->assertOk()
            ->assertSee(pathinfo($stored['logoAdminLogin'], PATHINFO_FILENAME));
    }

    public function test_mail_settings_save_separately_and_never_leak_to_public_api(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(ManageStore::class)
            ->fillForm([
                'mail' => [
                    'orderEmailEnabled' => true,
                    'orderNotifyEmail' => 'orders@queensouhaila.ae',
                    'mailHost' => 'smtp.hostinger.com',
                    'mailPort' => 465,
                    'mailEncryption' => 'ssl',
                    'mailUsername' => 'noreply@queensouhaila.ae',
                    'mailPassword' => 'super-secret-pass',
                    'mailFromAddress' => 'noreply@queensouhaila.ae',
                    'mailFromName' => 'Queen Souhaila',
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $mail = MailSettings::get();
        $this->assertTrue($mail['orderEmailEnabled']);
        $this->assertSame('orders@queensouhaila.ae', $mail['orderNotifyEmail']);
        $this->assertSame('smtp.hostinger.com', $mail['mailHost']);
        $this->assertSame('super-secret-pass', $mail['mailPassword']);

        $apiJson = $this->getJson('/api/settings')->assertOk()->getContent();
        $this->assertStringNotContainsString('super-secret-pass', $apiJson);
        $this->assertStringNotContainsString('mailPassword', $apiJson);
    }

    public function test_new_order_sends_admin_email_alert_when_enabled(): void
    {
        Mail::fake();

        MailSettings::save([
            'orderEmailEnabled' => true,
            'orderNotifyEmail' => 'owner@queensouhaila.ae',
            'mailHost' => '',
        ]);

        $product = Product::query()->create(['code' => 'E1', 'slug' => 'e1', 'name_ar' => 'عباية بريد', 'price' => 500]);
        $product->variants()->create([
            'color_id' => Color::query()->create(['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414'])->id,
            'size_id' => Size::query()->create(['label' => '54'])->id,
            'sku' => 'E1-B-54',
            'stock' => 5,
        ]);

        $this->postJson('/api/orders', [
            'customer' => ['name' => 'هند', 'phone' => '0501234567', 'city' => 'دبي', 'address' => 'دبي مول', 'payment' => 'cod'],
            'items' => [['id' => $product->id, 'color' => 'black', 'size' => '54', 'qty' => 1]],
        ])->assertCreated();

        Mail::assertSent(NewOrderAdminMail::class, fn (NewOrderAdminMail $mail): bool => $mail->hasTo('owner@queensouhaila.ae')
            && $mail->order->customer_name === 'هند');
    }

    public function test_orders_ping_requires_permission_and_returns_latest_order(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->staff('catalog_manager')->create())
            ->getJson('/lunchlab/orders-ping')
            ->assertForbidden();

        $this->actingAs(User::factory()->staff('order_staff')->create())
            ->getJson('/lunchlab/orders-ping')
            ->assertOk()
            ->assertJsonPath('latestOrderId', $order->id)
            ->assertJsonPath('latestOrderNumber', $order->number);
    }
}
