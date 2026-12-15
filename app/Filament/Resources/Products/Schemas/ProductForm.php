<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Support\Localized;
use App\Models\Category;
use App\Models\Color;
use App\Models\Fabric;
use App\Models\Product;
use App\Models\Size;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Tabs::make('product')
                        ->persistTabInQueryString()
                        ->tabs([
                            static::detailsTab(),
                            static::mediaTab(),
                            static::pricingTab(),
                            static::inventoryTab(),
                            static::seoTab(),
                        ]),
                ])->columnSpan(['default' => 3, 'lg' => 2]),

                Group::make([
                    static::visibilitySection(),
                    static::organizationSection(),
                    static::performanceSection(),
                ])->columnSpan(['default' => 3, 'lg' => 1]),
            ]);
    }

    protected static function label(string $key): string
    {
        return __("admin.products.fields.{$key}");
    }

    protected static function detailsTab(): Tab
    {
        return Tab::make(__('admin.products.tabs.details'))
            ->icon(Heroicon::OutlinedDocumentText)
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('code')
                        ->label(static::label('code'))
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set, ?string $state, ?string $old, string $operation) => static::fillSlug(
                            $get,
                            $set,
                            $operation,
                            previousSource: $get('name_en') ?: $old,
                            source: $get('name_en') ?: $state,
                        )),
                    TextInput::make('slug')
                        ->label(static::label('slug'))
                        ->helperText(__('admin.products.hints.slug'))
                        ->maxLength(191)
                        ->alphaDash()
                        ->unique(ignoreRecord: true),
                ]),
                Tabs::make('language')
                    ->contained(false)
                    ->tabs([
                        Tab::make(__('admin.common.arabic'))->schema([
                            TextInput::make('name_ar')
                                ->label(static::label('name_ar'))
                                ->required()
                                ->maxLength(191)
                                ->extraInputAttributes(['dir' => 'rtl']),
                            Textarea::make('description')
                                ->label(static::label('description'))
                                ->rows(5)
                                ->extraInputAttributes(['dir' => 'rtl']),
                            TagsInput::make('care')
                                ->label(static::label('care'))
                                ->helperText(__('admin.products.hints.care')),
                        ]),
                        Tab::make(__('admin.common.english'))->schema([
                            TextInput::make('name_en')
                                ->label(static::label('name_en'))
                                ->maxLength(191)
                                ->extraInputAttributes(['dir' => 'ltr'])
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set, ?string $state, ?string $old, string $operation) => static::fillSlug(
                                    $get,
                                    $set,
                                    $operation,
                                    previousSource: $old ?: $get('code'),
                                    source: $state ?: $get('code'),
                                )),
                            Textarea::make('description_en')
                                ->label(static::label('description'))
                                ->rows(5)
                                ->extraInputAttributes(['dir' => 'ltr']),
                            TagsInput::make('care_en')
                                ->label(static::label('care'))
                                ->helperText(__('admin.products.hints.care')),
                        ]),
                    ]),
            ]);
    }

    protected static function mediaTab(): Tab
    {
        return Tab::make(__('admin.products.tabs.media'))
            ->icon(Heroicon::OutlinedPhoto)
            ->visibleOn('create')
            ->schema([
                FileUpload::make('new_images')
                    ->label(static::label('images'))
                    ->helperText(__('admin.products.hints.media_create'))
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->panelLayout('grid')
                    ->imageEditor()
                    ->maxSize(5120)
                    ->disk('public')
                    ->directory('products'),
            ]);
    }

    protected static function pricingTab(): Tab
    {
        $currency = __('admin.common.currency');

        return Tab::make(__('admin.products.tabs.pricing'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('price')
                        ->label(static::label('price'))
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->suffix($currency)
                        ->live(onBlur: true),
                    TextInput::make('compare_at_price')
                        ->label(static::label('compare_at_price'))
                        ->helperText(__('admin.products.hints.compare_at_price'))
                        ->numeric()
                        ->minValue(0)
                        ->suffix($currency),
                ]),
                Section::make(static::label('sale_price'))
                    ->description(__('admin.products.hints.sale_price'))
                    ->icon(Heroicon::OutlinedClock)
                    ->compact()
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('sale_price')
                                ->label(static::label('sale_price'))
                                ->numeric()
                                ->minValue(0)
                                ->suffix($currency)
                                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    if (filled($value) && filled($get('price')) && (float) $value >= (float) $get('price')) {
                                        $fail(__('admin.products.validation.sale_lower'));
                                    }
                                }),
                            DateTimePicker::make('sale_starts_at')
                                ->label(static::label('sale_starts_at'))
                                ->native(false)
                                ->seconds(false),
                            DateTimePicker::make('sale_ends_at')
                                ->label(static::label('sale_ends_at'))
                                ->native(false)
                                ->seconds(false)
                                ->afterOrEqual(fn (Get $get): ?string => $get('sale_starts_at') ?: null),
                        ]),
                    ]),
            ]);
    }

    protected static function inventoryTab(): Tab
    {
        return Tab::make(__('admin.products.tabs.inventory'))
            ->icon(Heroicon::OutlinedSquare3Stack3d)
            ->visibleOn('create')
            ->schema([
                CheckboxList::make('generator_colors')
                    ->label(static::label('colors'))
                    ->helperText(__('admin.products.hints.variants_create'))
                    ->options(fn (): array => Color::query()->orderBy('sort_order')->get()
                        ->mapWithKeys(fn (Color $color): array => [$color->id => Localized::pick($color->name_ar, $color->name_en)])
                        ->all())
                    ->columns(['default' => 2, 'md' => 4])
                    ->bulkToggleable(),
                CheckboxList::make('generator_sizes')
                    ->label(static::label('sizes'))
                    ->options(fn (): array => Size::query()->orderBy('sort_order')->pluck('label', 'id')->all())
                    ->columns(['default' => 3, 'md' => 6])
                    ->bulkToggleable()
                    ->requiredWith('generator_colors'),
                TextInput::make('generator_stock')
                    ->label(static::label('initial_stock'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
            ]);
    }

    protected static function seoTab(): Tab
    {
        return Tab::make(__('admin.products.tabs.seo'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('meta_title')
                        ->label(static::label('meta_title').' — '.__('admin.common.arabic'))
                        ->maxLength(70),
                    TextInput::make('meta_title_en')
                        ->label(static::label('meta_title').' — English')
                        ->maxLength(70),
                    Textarea::make('meta_description')
                        ->label(static::label('meta_description').' — '.__('admin.common.arabic'))
                        ->rows(3)
                        ->maxLength(160),
                    Textarea::make('meta_description_en')
                        ->label(static::label('meta_description').' — English')
                        ->rows(3)
                        ->maxLength(160),
                ]),
            ]);
    }

    protected static function visibilitySection(): Section
    {
        return Section::make(static::label('status'))
            ->icon(Heroicon::OutlinedEye)
            ->schema([
                ToggleButtons::make('status')
                    ->hiddenLabel()
                    ->options(static::statusOptions())
                    ->colors(['draft' => 'gray', 'active' => 'success', 'archived' => 'warning'])
                    ->icons([
                        'draft' => Heroicon::OutlinedPencilSquare,
                        'active' => Heroicon::OutlinedCheckCircle,
                        'archived' => Heroicon::OutlinedArchiveBox,
                    ])
                    ->inline()
                    ->default('active')
                    ->required(),
                Toggle::make('is_new')
                    ->label(static::label('is_new')),
                Toggle::make('has_trim')
                    ->label(static::label('has_trim')),
                TextInput::make('featured_order')
                    ->label(static::label('featured_order'))
                    ->helperText(__('admin.products.hints.featured_order'))
                    ->numeric()
                    ->integer()
                    ->minValue(0),
            ]);
    }

    protected static function organizationSection(): Section
    {
        return Section::make(__('admin.products.tabs.organization'))
            ->icon(Heroicon::OutlinedTag)
            ->schema([
                Select::make('kind')
                    ->label(static::label('kind'))
                    ->options(static::kindOptions())
                    ->default('abaya')
                    ->native(false)
                    ->required(),
                Select::make('categories')
                    ->label(static::label('categories'))
                    ->relationship('categories', 'name_ar')
                    ->getOptionLabelFromRecordUsing(fn (Category $category): string => Localized::pick($category->name_ar, $category->name_en))
                    ->multiple()
                    ->preload()
                    ->searchable(['name_ar', 'name_en']),
                Select::make('fabric_id')
                    ->label(static::label('fabric'))
                    ->relationship('fabric', 'name_ar')
                    ->getOptionLabelFromRecordUsing(fn (Fabric $fabric): string => Localized::pick($fabric->name_ar, $fabric->name_en))
                    ->searchable(['name_ar', 'name_en'])
                    ->preload(),
            ]);
    }

    protected static function performanceSection(): Section
    {
        return Section::make(__('admin.products.tabs.performance'))
            ->icon(Heroicon::OutlinedChartBar)
            ->visibleOn('edit')
            ->columns(3)
            ->schema([
                TextEntry::make('sales_count')
                    ->label(static::label('sales'))
                    ->numeric(),
                TextEntry::make('rating_avg')
                    ->label(static::label('rating'))
                    ->icon(Heroicon::Star)
                    ->iconColor('gold'),
                TextEntry::make('reviews_count')
                    ->label(static::label('reviews'))
                    ->numeric(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return collect(['draft', 'active', 'archived'])
            ->mapWithKeys(fn (string $status): array => [$status => __("admin.products.statuses.{$status}")])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public static function kindOptions(): array
    {
        return collect(['abaya', 'hijab', 'set'])
            ->mapWithKeys(fn (string $kind): array => [$kind => __("admin.products.kinds.{$kind}")])
            ->all();
    }

    /**
     * Keeps the slug in sync with the name/code on create until the user edits it by hand.
     */
    protected static function fillSlug(Get $get, Set $set, string $operation, ?string $previousSource, ?string $source): void
    {
        if ($operation !== 'create' || blank($source)) {
            return;
        }

        $current = (string) $get('slug');
        $previousAuto = Str::slug((string) $previousSource);
        $wasGenerated = $current === '' || $current === $previousAuto || preg_match('/^'.preg_quote($previousAuto, '/').'-\d+$/', $current) === 1;

        if (! $wasGenerated) {
            return;
        }

        $set('slug', static::ensureSlug(['slug' => $source]));
    }

    /**
     * Guarantees a slug when the form leaves it empty.
     *
     * @param  array<string, mixed>  $data
     */
    public static function ensureSlug(array $data, ?Product $ignore = null): string
    {
        $base = Str::slug($data['slug'] ?? '') ?: Str::slug($data['name_en'] ?? '') ?: Str::slug($data['code'] ?? '') ?: 'product';

        $slug = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('slug', $slug)->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
