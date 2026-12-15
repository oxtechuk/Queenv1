<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Support\DiscountLabels;
use App\Models\Coupon;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class CouponForm
{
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
                        ->icon(Heroicon::OutlinedTicket)
                        ->columns(2)
                        ->schema([
                            TextInput::make('code')
                                ->label(static::label('code'))
                                ->helperText(__('admin.discounts.hints.code'))
                                ->required()
                                ->maxLength(50)
                                ->alphaDash()
                                ->unique(ignoreRecord: true)
                                ->dehydrateStateUsing(fn (string $state): string => Str::upper(trim($state)))
                                ->extraInputAttributes(['dir' => 'ltr', 'style' => 'text-transform: uppercase'])
                                ->suffixAction(
                                    Action::make('generateCode')
                                        ->label(__('admin.discounts.actions.generate_code'))
                                        ->icon(Heroicon::OutlinedSparkles)
                                        ->action(fn (Set $set): mixed => $set('code', static::randomCode())),
                                )
                                ->columnSpanFull(),
                            TextInput::make('description_ar')
                                ->label(static::label('description').' — '.__('admin.common.arabic'))
                                ->maxLength(191),
                            TextInput::make('description_en')
                                ->label(static::label('description').' — English')
                                ->maxLength(191),
                        ]),
                    Section::make(__('admin.discounts.sections.discount'))
                        ->icon(Heroicon::OutlinedReceiptPercent)
                        ->columns(2)
                        ->schema([
                            ToggleButtons::make('type')
                                ->label(static::label('type'))
                                ->options(DiscountLabels::types(['percent', 'fixed', 'free_shipping']))
                                ->icons([
                                    'percent' => Heroicon::OutlinedReceiptPercent,
                                    'fixed' => Heroicon::OutlinedBanknotes,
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
                                ->required(fn (Get $get): bool => $get('type') !== 'free_shipping')
                                ->visible(fn (Get $get): bool => $get('type') !== 'free_shipping')
                                ->dehydrateStateUsing(fn (?string $state): float => (float) $state),
                            TextInput::make('max_discount')
                                ->label(static::label('max_discount'))
                                ->helperText(__('admin.discounts.hints.max_discount'))
                                ->numeric()
                                ->minValue(0)
                                ->suffix($currency)
                                ->visible(fn (Get $get): bool => $get('type') === 'percent'),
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
                                ->afterOrEqual(fn (Get $get): ?string => $get('starts_at') ?: null),
                        ]),
                    Section::make(__('admin.discounts.sections.limits'))
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->schema([
                            TextInput::make('max_uses')
                                ->label(static::label('max_uses'))
                                ->helperText(__('admin.discounts.hints.unlimited'))
                                ->numeric()
                                ->integer()
                                ->minValue(1),
                            TextInput::make('per_customer_limit')
                                ->label(static::label('per_customer_limit'))
                                ->helperText(__('admin.discounts.hints.unlimited'))
                                ->numeric()
                                ->integer()
                                ->minValue(1),
                            Toggle::make('first_order_only')
                                ->label(static::label('first_order_only')),
                        ]),
                    Section::make(__('admin.discounts.sections.stats'))
                        ->icon(Heroicon::OutlinedChartBar)
                        ->visibleOn('edit')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('used_count')
                                ->label(static::label('used_count'))
                                ->formatStateUsing(fn (int $state, Coupon $record): string => $record->max_uses ? "{$state} / {$record->max_uses}" : (string) $state),
                            TextEntry::make('total_discount')
                                ->label(static::label('total_discount'))
                                ->state(fn (Coupon $record): string => OrderLabels::money($record->usages()->sum('discount'))),
                        ]),
                ])->columnSpan(['default' => 3, 'lg' => 1]),
            ]);
    }

    public static function randomCode(string $prefix = 'QS'): string
    {
        do {
            $code = Str::upper($prefix.Str::random(6));
        } while (Coupon::query()->where('code', $code)->exists());

        return $code;
    }
}
