<?php

namespace App\Filament\Resources\Promotions\Schemas;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Support\DiscountLabels;
use App\Models\Promotion;
use Filament\Forms\Components\DateTimePicker;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PromotionForm
{
    /**
     * @var list<string>
     */
    public const TYPES = ['percent', 'fixed', 'buy_x_get_y', 'free_shipping'];

    protected static function label(string $key): string
    {
        return __("admin.discounts.fields.{$key}");
    }

    public static function configure(Schema $schema): Schema
    {
        $currency = __('admin.common.currency');

        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make(__('admin.discounts.sections.basics'))
                        ->icon(Heroicon::OutlinedGift)
                        ->schema([
                            Tabs::make('language')
                                ->contained(false)
                                ->tabs([
                                    static::languageTab('ar', __('admin.common.arabic'), 'rtl', required: true),
                                    static::languageTab('en', __('admin.common.english'), 'ltr'),
                                ]),
                        ]),
                    Section::make(__('admin.discounts.sections.discount'))
                        ->icon(Heroicon::OutlinedReceiptPercent)
                        ->columns(2)
                        ->schema([
                            ToggleButtons::make('type')
                                ->label(static::label('type'))
                                ->options(DiscountLabels::types(self::TYPES))
                                ->icons([
                                    'percent' => Heroicon::OutlinedReceiptPercent,
                                    'fixed' => Heroicon::OutlinedBanknotes,
                                    'buy_x_get_y' => Heroicon::OutlinedGift,
                                    'free_shipping' => Heroicon::OutlinedTruck,
                                ])
                                ->default('percent')
                                ->inline()
                                ->live()
                                ->required()
                                ->columnSpanFull(),
                            TextInput::make('value')
                                ->label(fn (Get $get): string => $get('type') === 'fixed' ? static::label('fixed_value') : static::label('percent_value'))
                                ->numeric()
                                ->minValue(0.01)
                                ->maxValue(fn (Get $get): ?int => $get('type') === 'percent' ? 100 : null)
                                ->suffix(fn (Get $get): string => $get('type') === 'fixed' ? $currency : '%')
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['percent', 'fixed'], true))
                                ->required(fn (Get $get): bool => in_array($get('type'), ['percent', 'fixed'], true)),
                            TextInput::make('buy_quantity')
                                ->label(static::label('buy_quantity'))
                                ->helperText(__('admin.discounts.hints.buy_x_get_y'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->visible(fn (Get $get): bool => $get('type') === 'buy_x_get_y')
                                ->required(fn (Get $get): bool => $get('type') === 'buy_x_get_y'),
                            TextInput::make('get_quantity')
                                ->label(static::label('get_quantity'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->visible(fn (Get $get): bool => $get('type') === 'buy_x_get_y')
                                ->required(fn (Get $get): bool => $get('type') === 'buy_x_get_y'),
                            TextInput::make('max_discount')
                                ->label(static::label('max_discount'))
                                ->helperText(__('admin.discounts.hints.max_discount'))
                                ->numeric()
                                ->minValue(0)
                                ->suffix($currency)
                                ->visible(fn (Get $get): bool => $get('type') !== 'free_shipping'),
                            TextInput::make('min_subtotal')
                                ->label(static::label('min_subtotal'))
                                ->numeric()
                                ->minValue(0)
                                ->suffix($currency),
                        ]),
                    Section::make(__('admin.discounts.sections.scope'))
                        ->icon(Heroicon::OutlinedFunnel)
                        ->schema(DiscountLabels::scopeFields()),
                ])->columnSpan(['default' => 3, 'lg' => 2]),

                Group::make([
                    Section::make(__('admin.discounts.sections.schedule'))
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->schema([
                            Toggle::make('is_active')
                                ->label(static::label('is_active'))
                                ->default(true),
                            DateTimePicker::make('starts_at')
                                ->label(static::label('starts_at'))
                                ->native(false)
                                ->seconds(false),
                            DateTimePicker::make('ends_at')
                                ->label(static::label('ends_at'))
                                ->native(false)
                                ->seconds(false)
                                ->afterOrEqual(fn (Get $get): ?string => $get('starts_at') ?: null)
                                ->required(fn (Get $get): bool => (bool) $get('is_flash_sale')),
                            TextInput::make('priority')
                                ->label(static::label('priority'))
                                ->helperText(__('admin.discounts.hints.priority'))
                                ->numeric()
                                ->integer()
                                ->default(0),
                            Toggle::make('combinable_with_coupons')
                                ->label(static::label('combinable_with_coupons'))
                                ->default(true),
                        ]),
                    Section::make(__('admin.discounts.sections.display'))
                        ->icon(Heroicon::OutlinedSparkles)
                        ->schema([
                            Grid::make(2)->schema([
                                TextInput::make('badge_ar')
                                    ->label(static::label('badge').' — '.__('admin.common.arabic'))
                                    ->maxLength(40),
                                TextInput::make('badge_en')
                                    ->label(static::label('badge').' — EN')
                                    ->maxLength(40),
                            ]),
                            Toggle::make('is_flash_sale')
                                ->label(static::label('is_flash_sale'))
                                ->live(),
                        ]),
                    Section::make(__('admin.discounts.sections.stats'))
                        ->icon(Heroicon::OutlinedChartBar)
                        ->visibleOn('edit')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('orders_count')
                                ->label(static::label('orders'))
                                ->state(fn (Promotion $record): int => $record->orders()->count()),
                            TextEntry::make('total_discount')
                                ->label(static::label('total_discount'))
                                ->state(fn (Promotion $record): string => OrderLabels::money($record->orders()->sum('promotion_discount'))),
                        ]),
                ])->columnSpan(['default' => 3, 'lg' => 1]),
            ]);
    }

    protected static function languageTab(string $locale, string $label, string $direction, bool $required = false): Tab
    {
        return Tab::make($label)->schema([
            TextInput::make("name_{$locale}")
                ->label(static::label('name'))
                ->required($required)
                ->maxLength(191)
                ->extraInputAttributes(['dir' => $direction]),
            Textarea::make("description_{$locale}")
                ->label(static::label('description'))
                ->rows(2)
                ->maxLength(500)
                ->extraInputAttributes(['dir' => $direction]),
        ]);
    }
}
