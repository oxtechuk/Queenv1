<?php

namespace App\Filament\Pages;

use App\Filament\Navigation\AdminNavigationGroup;
use App\Models\Setting;
use App\Services\AdminAppearance;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class Appearance extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Settings;

    protected static ?int $navigationSort = 90;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('appearance.manage');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.appearance.title');
    }

    public function getTitle(): string
    {
        return __('admin.appearance.title');
    }

    public function getSubheading(): string
    {
        return __('admin.appearance.subtitle');
    }

    public function mount(): void
    {
        $this->form->fill(AdminAppearance::current());
    }

    public function form(Schema $schema): Schema
    {
        $colorFields = collect(['primary', 'accent', 'danger', 'surface', 'sand'])
            ->map(fn (string $key): ColorPicker => ColorPicker::make($key)
                ->label(__("admin.appearance.{$key}"))
                ->hex()
                ->regex('/^#[0-9A-Fa-f]{6}$/')
                ->required(fn (Get $get): bool => $get('preset') === 'custom'))
            ->all();

        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('admin.appearance.section_theme'))
                    ->description(__('admin.appearance.section_theme_description'))
                    ->icon(Heroicon::OutlinedPaintBrush)
                    ->schema([
                        View::make('filament.admin.appearance-swatches')
                            ->viewData(['presets' => AdminAppearance::presets()]),
                        Radio::make('preset')
                            ->hiddenLabel()
                            ->options(collect([...array_keys(AdminAppearance::presets()), 'custom'])
                                ->mapWithKeys(fn (string $preset): array => [$preset => __("admin.appearance.presets.{$preset}")])
                                ->all())
                            ->inline()
                            ->live()
                            ->required(),
                    ]),
                Section::make(__('admin.appearance.section_custom'))
                    ->description(__('admin.appearance.section_custom_description'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->visible(fn (Get $get): bool => $get('preset') === 'custom')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])->schema($colorFields),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('admin.appearance.save'))
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $value = ['preset' => $state['preset']];

        if ($state['preset'] === 'custom') {
            foreach (['primary', 'accent', 'danger', 'surface', 'sand'] as $key) {
                $value[$key] = strtoupper($state[$key]);
            }
        }

        Setting::query()->updateOrCreate(
            ['key' => AdminAppearance::SETTING_KEY],
            ['value' => $value],
        );

        AdminAppearance::flush();

        Notification::make()
            ->title(__('admin.appearance.saved'))
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }
}
