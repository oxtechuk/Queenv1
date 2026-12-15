<?php

namespace App\Filament\Pages;

use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Resources\ShippingCities\ShippingCityResource;
use App\Services\StoreSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageStore extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Settings;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'store-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('settings.view');
    }

    public static function canEditSettings(): bool
    {
        return (bool) auth()->user()?->can('settings.update');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.store_settings.title');
    }

    public function getTitle(): string
    {
        return __('admin.store_settings.title');
    }

    public function getSubheading(): string
    {
        return __('admin.store_settings.subtitle');
    }

    public function mount(): void
    {
        $settings = StoreSettings::get();
        $settings['announcements'] = array_values(array_filter((array) ($settings['announcements'] ?? []), 'is_string'));

        $this->form->fill($settings);
    }

    protected static function label(string $key): string
    {
        return __("admin.store_settings.fields.{$key}");
    }

    protected static function logoUpload(string $field, string $key): FileUpload
    {
        return FileUpload::make($field)
            ->label(static::label($key))
            ->helperText(static::label("{$key}_hint"))
            ->image()
            ->imageEditor()
            ->maxSize(4096)
            ->disk('public')
            ->directory('branding');
    }

    public function form(Schema $schema): Schema
    {
        $currency = __('admin.common.currency');

        return $schema
            ->statePath('data')
            ->disabled(! static::canEditSettings())
            ->components([
                Tabs::make('settings')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('admin.store_settings.tabs.store'))
                            ->icon(Heroicon::OutlinedBuildingStorefront)
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('name')->label(static::label('name'))->required()->maxLength(100),
                                    TextInput::make('nameEn')->label(static::label('name_en'))->maxLength(100),
                                    TextInput::make('tagline')->label(static::label('tagline'))->maxLength(100),
                                    TextInput::make('currency')->label(static::label('currency'))->required()->maxLength(16),
                                ]),
                                Section::make(__('admin.store_settings.sections.logos'))
                                    ->icon(Heroicon::OutlinedPhoto)
                                    ->columns(2)
                                    ->schema([
                                        static::logoUpload('logo', 'logo'),
                                        static::logoUpload('logoTransparent', 'logo_transparent'),
                                        static::logoUpload('logoFooter', 'logo_footer'),
                                        static::logoUpload('logoAdminSidebar', 'logo_admin_sidebar'),
                                        static::logoUpload('logoAdminLogin', 'logo_admin_login'),
                                    ]),
                            ]),
                        Tab::make(__('admin.store_settings.tabs.contact'))
                            ->icon(Heroicon::OutlinedPhone)
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('email')->label(static::label('email'))->email()->maxLength(150),
                                    TextInput::make('phone')->label(static::label('phone'))->tel()->maxLength(30),
                                    TextInput::make('whatsapp')
                                        ->label(static::label('whatsapp'))
                                        ->helperText(static::label('whatsapp_hint'))
                                        ->regex('/^\d{8,15}$/')
                                        ->extraInputAttributes(['dir' => 'ltr']),
                                ]),
                                Grid::make(3)->schema([
                                    TextInput::make('social.instagram')->label(static::label('instagram'))->url()->maxLength(255),
                                    TextInput::make('social.tiktok')->label(static::label('tiktok'))->url()->maxLength(255),
                                    TextInput::make('social.snapchat')->label(static::label('snapchat'))->url()->maxLength(255),
                                ]),
                            ]),
                        Tab::make(__('admin.store_settings.tabs.announcements'))
                            ->icon(Heroicon::OutlinedMegaphone)
                            ->schema([
                                TagsInput::make('announcements')
                                    ->label(static::label('announcements'))
                                    ->helperText(static::label('announcements_hint'))
                                    ->reorderable()
                                    ->nestedRecursiveRules(['string', 'max:160']),
                            ]),
                        Tab::make(__('admin.store_settings.tabs.shipping'))
                            ->icon(Heroicon::OutlinedTruck)
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('defaultShippingRate')
                                        ->label(static::label('default_shipping_rate'))
                                        ->helperText(static::label('default_shipping_rate_hint'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->required()
                                        ->suffix($currency),
                                    TextInput::make('freeShippingOver')
                                        ->label(static::label('free_shipping_over'))
                                        ->helperText(static::label('free_shipping_over_hint'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->required()
                                        ->suffix($currency),
                                ]),
                                Actions::make([
                                    Action::make('cities')
                                        ->label(static::label('manage_cities'))
                                        ->icon(Heroicon::OutlinedMapPin)
                                        ->color('gray')
                                        ->url(fn (): string => ShippingCityResource::getUrl())
                                        ->visible(fn (): bool => ShippingCityResource::canAccess()),
                                ]),
                            ]),
                        Tab::make(__('admin.store_settings.tabs.payments'))
                            ->icon(Heroicon::OutlinedCreditCard)
                            ->schema([
                                CheckboxList::make('paymentMethods')
                                    ->label(static::label('payment_methods'))
                                    ->helperText(static::label('payment_methods_hint'))
                                    ->options(collect(StoreSettings::PAYMENT_METHODS)
                                        ->mapWithKeys(fn (string $method): array => [$method => OrderLabels::paymentMethod($method)])
                                        ->all())
                                    ->columns(['default' => 1, 'md' => 3])
                                    ->required()
                                    ->minItems(1)
                                    ->validationMessages(['required' => __('admin.store_settings.one_payment_required')]),
                            ]),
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
                            ->label(__('admin.store_settings.save'))
                            ->submit('save')
                            ->visible(fn (): bool => static::canEditSettings()),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canEditSettings(), 403);

        $state = $this->form->getState();

        StoreSettings::save([
            'name' => $state['name'],
            'nameEn' => $state['nameEn'] ?? null,
            'tagline' => $state['tagline'] ?? null,
            'logo' => $state['logo'] ?? null,
            'logoTransparent' => $state['logoTransparent'] ?? null,
            'logoFooter' => $state['logoFooter'] ?? null,
            'logoAdminSidebar' => $state['logoAdminSidebar'] ?? null,
            'logoAdminLogin' => $state['logoAdminLogin'] ?? null,
            'currency' => $state['currency'],
            'email' => $state['email'] ?? null,
            'phone' => $state['phone'] ?? null,
            'whatsapp' => $state['whatsapp'] ?? null,
            'social' => [
                'instagram' => $state['social']['instagram'] ?? '',
                'tiktok' => $state['social']['tiktok'] ?? '',
                'snapchat' => $state['social']['snapchat'] ?? '',
            ],
            'announcements' => array_values(array_filter($state['announcements'] ?? [])),
            'defaultShippingRate' => (float) $state['defaultShippingRate'],
            'freeShippingOver' => (float) $state['freeShippingOver'],
            'paymentMethods' => array_values(array_intersect(StoreSettings::PAYMENT_METHODS, $state['paymentMethods'] ?? [])),
        ]);

        Notification::make()
            ->title(__('admin.store_settings.saved'))
            ->success()
            ->send();
    }
}
