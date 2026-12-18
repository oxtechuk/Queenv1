<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Support\Localized;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    static::itemsSection(),
                    static::summarySection(),
                    static::timelineSection(),
                ])->columnSpan(['default' => 3, 'lg' => 2]),
                Group::make([
                    static::statusSection(),
                    static::customerSection(),
                    static::paymentsSection(),
                ])->columnSpan(['default' => 3, 'lg' => 1]),
            ]);
    }

    protected static function label(string $key): string
    {
        return __("admin.orders.fields.{$key}");
    }

    protected static function itemsSection(): Section
    {
        return Section::make(__('admin.orders.sections.items'))
            ->icon(Heroicon::OutlinedShoppingBag)
            ->schema([
                RepeatableEntry::make('items')
                    ->hiddenLabel()
                    ->contained(false)
                    ->schema([
                        Grid::make(['default' => 4, 'md' => 12])->schema([
                            ImageEntry::make('image')
                                ->hiddenLabel()
                                ->state(fn (OrderItem $record): ?string => $record->product?->primaryImage ? url($record->product->primaryImage->url) : null)
                                ->defaultImageUrl(asset('images/admin/product-placeholder.svg'))
                                ->imageHeight('4.5rem')
                                ->extraImgAttributes(['class' => 'qs-product-thumb'])
                                ->columnSpan(['default' => 1, 'md' => 2]),
                            TextEntry::make('name')
                                ->hiddenLabel()
                                ->weight(FontWeight::SemiBold)
                                ->helperText(fn (OrderItem $record): string => $record->code.' · '.$record->color_name.' / '.$record->size
                                    .($record->custom_details ? ' — '.$record->custom_details : ''))
                                ->columnSpan(['default' => 3, 'md' => 5]),
                            TextEntry::make('qty')
                                ->label(static::label('qty'))
                                ->formatStateUsing(fn (int $state, OrderItem $record): string => $state.' × '.OrderLabels::money($record->unit_price))
                                ->columnSpan(['default' => 2, 'md' => 3]),
                            TextEntry::make('line_total')
                                ->label(static::label('line_total'))
                                ->formatStateUsing(fn (float $state): string => OrderLabels::money($state))
                                ->weight(FontWeight::SemiBold)
                                ->columnSpan(['default' => 2, 'md' => 2]),
                        ]),
                    ]),
            ]);
    }

    protected static function summarySection(): Section
    {
        return Section::make(__('admin.orders.sections.summary'))
            ->icon(Heroicon::OutlinedReceiptPercent)
            ->columns(['default' => 2, 'md' => 4])
            ->schema([
                TextEntry::make('subtotal')
                    ->label(static::label('subtotal'))
                    ->formatStateUsing(fn (float $state): string => OrderLabels::money($state)),
                TextEntry::make('discount')
                    ->label(static::label('discount'))
                    ->formatStateUsing(fn (float $state): string => $state > 0 ? '- '.OrderLabels::money($state) : '—')
                    ->helperText(fn (Order $record): ?string => collect([
                        $record->promotion_discount > 0
                            ? Localized::pick($record->promotion?->name_ar, $record->promotion?->name_en).' '.OrderLabels::money($record->promotion_discount)
                            : null,
                        $record->coupon_code
                            ? $record->coupon_code.($record->coupon_discount > 0 ? ' '.OrderLabels::money($record->coupon_discount) : '')
                            : null,
                    ])->filter()->implode(' + ') ?: null)
                    ->color(fn (float $state): ?string => $state > 0 ? 'danger' : null),
                TextEntry::make('shipping')
                    ->label(static::label('shipping'))
                    ->formatStateUsing(fn (float $state): string => $state > 0 ? OrderLabels::money($state) : static::label('free')),
                TextEntry::make('total')
                    ->label(static::label('total'))
                    ->formatStateUsing(fn (float $state): string => OrderLabels::money($state))
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold)
                    ->color('primary'),
            ]);
    }

    protected static function timelineSection(): Section
    {
        return Section::make(__('admin.orders.sections.timeline'))
            ->icon(Heroicon::OutlinedClock)
            ->collapsible()
            ->schema([
                RepeatableEntry::make('statusHistory')
                    ->hiddenLabel()
                    ->contained(false)
                    ->schema([
                        Grid::make(['default' => 2, 'md' => 4])->schema([
                            TextEntry::make('to_value')
                                ->hiddenLabel()
                                ->badge()
                                ->formatStateUsing(fn (string $state, OrderStatusHistory $record): string => $record->field === 'payment_status'
                                    ? OrderLabels::paymentStatus($state)
                                    : OrderLabels::status($state))
                                ->color(fn (string $state, OrderStatusHistory $record): string => $record->field === 'payment_status'
                                    ? OrderLabels::paymentStatusColor($state)
                                    : OrderLabels::statusColor($state))
                                ->helperText(fn (OrderStatusHistory $record): string => __("admin.orders.history_fields.{$record->field}")),
                            TextEntry::make('note')
                                ->hiddenLabel()
                                ->placeholder('—')
                                ->columnSpan(['default' => 2, 'md' => 1]),
                            TextEntry::make('user.name')
                                ->hiddenLabel()
                                ->icon(Heroicon::OutlinedUser)
                                ->placeholder(static::label('system')),
                            TextEntry::make('created_at')
                                ->hiddenLabel()
                                ->dateTime('Y-m-d H:i')
                                ->icon(Heroicon::OutlinedCalendar),
                        ]),
                    ]),
            ]);
    }

    protected static function statusSection(): Section
    {
        return Section::make(static::label('status'))
            ->icon(Heroicon::OutlinedFlag)
            ->columns(2)
            ->schema([
                TextEntry::make('status')
                    ->label(static::label('status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderLabels::status($state))
                    ->icon(fn (string $state): Heroicon => OrderLabels::statusIcon($state))
                    ->color(fn (string $state): string => OrderLabels::statusColor($state)),
                TextEntry::make('payment_status')
                    ->label(static::label('payment_status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderLabels::paymentStatus($state))
                    ->color(fn (string $state): string => OrderLabels::paymentStatusColor($state)),
                TextEntry::make('payment_method')
                    ->label(static::label('payment_method'))
                    ->formatStateUsing(fn (string $state): string => OrderLabels::paymentMethod($state)),
                TextEntry::make('created_at')
                    ->label(static::label('created_at'))
                    ->dateTime('Y-m-d H:i'),
                TextEntry::make('tracking_number')
                    ->label(static::label('tracking_number'))
                    ->fontFamily('mono')
                    ->copyable()
                    ->placeholder('—')
                    ->columnSpanFull(),
            ]);
    }

    protected static function customerSection(): Section
    {
        return Section::make(__('admin.orders.sections.customer'))
            ->icon(Heroicon::OutlinedUser)
            ->schema([
                TextEntry::make('customer_name')
                    ->label(static::label('customer_name'))
                    ->weight(FontWeight::SemiBold),
                TextEntry::make('phone')
                    ->label(static::label('phone'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->url(fn (Order $record): string => 'tel:'.$record->phone)
                    ->copyable(),
                TextEntry::make('email')
                    ->label(static::label('email'))
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->placeholder('—'),
                TextEntry::make('city_name')
                    ->label(static::label('city'))
                    ->icon(Heroicon::OutlinedMapPin),
                TextEntry::make('address')
                    ->label(static::label('address')),
                TextEntry::make('notes')
                    ->label(static::label('notes'))
                    ->placeholder('—'),
            ]);
    }

    protected static function paymentsSection(): Section
    {
        return Section::make(__('admin.orders.sections.payments'))
            ->icon(Heroicon::OutlinedCreditCard)
            ->visible(fn (Order $record): bool => $record->payments->isNotEmpty())
            ->collapsible()
            ->schema([
                RepeatableEntry::make('payments')
                    ->hiddenLabel()
                    ->schema([
                        TextEntry::make('gateway')
                            ->label(static::label('gateway'))
                            ->formatStateUsing(fn (string $state): string => ucfirst($state))
                            ->helperText(fn (Payment $record): ?string => $record->gateway_ref),
                        TextEntry::make('status')
                            ->badge()
                            ->hiddenLabel()
                            ->color(fn (string $state): string => match ($state) {
                                'paid' => 'success',
                                'failed' => 'danger',
                                default => 'gray',
                            }),
                        TextEntry::make('amount')
                            ->label(static::label('amount'))
                            ->formatStateUsing(fn (float $state): string => OrderLabels::money($state)),
                    ])
                    ->columns(3),
            ]);
    }
}
