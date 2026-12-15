<?php

namespace Tests\Feature;

use App\Filament\Pages\Appearance;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Setting;
use App\Models\User;
use App\Services\AdminAppearance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelAppearanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        AdminAppearance::flush();
    }

    protected function admin(): User
    {
        return User::factory()->staff()->create();
    }

    public function test_default_palette_is_used_when_no_appearance_is_saved(): void
    {
        $this->assertSame('evergreen', AdminAppearance::current()['preset']);
        $this->assertSame('#173D35', AdminAppearance::current()['primary']);
    }

    public function test_unknown_preset_falls_back_to_default(): void
    {
        Setting::query()->create(['key' => 'appearance', 'value' => ['preset' => 'neon']]);

        $this->assertSame('evergreen', AdminAppearance::current()['preset']);
    }

    public function test_custom_palette_ignores_invalid_colors(): void
    {
        Setting::query()->create(['key' => 'appearance', 'value' => [
            'preset' => 'custom',
            'primary' => '#112233',
            'accent' => 'red;}body{display:none',
        ]]);

        $palette = AdminAppearance::current();

        $this->assertSame('#112233', $palette['primary']);
        $this->assertSame('#B99A60', $palette['accent']);
    }

    public function test_dashboard_renders_with_saved_palette(): void
    {
        Setting::query()->create(['key' => 'appearance', 'value' => ['preset' => 'burgundy']]);

        $this->actingAs($this->admin())
            ->get('/lunchlab')
            ->assertOk()
            ->assertSee('--qs-primary:#641316', false);
    }

    public function test_non_admin_cannot_open_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get('/lunchlab')
            ->assertForbidden();
    }

    public function test_appearance_page_saves_custom_palette(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Appearance::class)
            ->fillForm([
                'preset' => 'custom',
                'primary' => '#223344',
                'accent' => '#aa8844',
                'danger' => '#550011',
                'surface' => '#faf7f2',
                'sand' => '#ccbbaa',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([
            'preset' => 'custom',
            'primary' => '#223344',
            'accent' => '#AA8844',
            'danger' => '#550011',
            'surface' => '#FAF7F2',
            'sand' => '#CCBBAA',
        ], Setting::getValue('appearance'));
    }

    public function test_appearance_page_rejects_invalid_custom_color(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Appearance::class)
            ->fillForm([
                'preset' => 'custom',
                'primary' => 'not-a-color',
                'accent' => '#aa8844',
                'danger' => '#550011',
                'surface' => '#faf7f2',
                'sand' => '#ccbbaa',
            ])
            ->call('save')
            ->assertHasFormErrors(['primary']);

        $this->assertNull(Setting::getValue('appearance'));
    }

    public function test_locale_switch_changes_panel_language(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.locale.switch', 'en'))->assertRedirect();

        $this->get(ProductResource::getUrl())
            ->assertOk()
            ->assertSee('Products')
            ->assertSee('Catalog');

        $this->get(route('admin.locale.switch', 'ar'));

        $this->get(OrderResource::getUrl())
            ->assertOk()
            ->assertSee('الطلبات')
            ->assertSee('المبيعات');
    }

    public function test_locale_switch_rejects_unsupported_locale(): void
    {
        $this->get(route('admin.locale.switch', 'fr'))->assertNotFound();
    }
}
