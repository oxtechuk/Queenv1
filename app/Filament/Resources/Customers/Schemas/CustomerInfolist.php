<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderLabels;
use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make(__('admin.customers.sections.profile'))
                    ->icon(Heroicon::OutlinedUser)
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        TextEntry::make('segment')
                            ->hiddenLabel()
                            ->state(fn (User $record): string => $record->segment())
                            ->formatStateUsing(fn (string $state): string => CustomerResource::segmentOptions()[$state] ?? $state)
                            ->badge()
                            ->color(fn (string $state): string => CustomerResource::segmentColor($state)),
                        TextEntry::make('phone')
                            ->label(__('admin.customers.fields.phone'))
                            ->icon(Heroicon::OutlinedPhone)
                            ->url(fn (User $record): ?string => $record->phone ? 'tel:'.$record->phone : null)
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label(__('admin.customers.fields.email'))
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->copyable()
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label(__('admin.customers.fields.joined_at'))
                            ->date(),
                    ]),
                Section::make(__('admin.customers.sections.stats'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->columnSpan(['default' => 3, 'lg' => 2])
                    ->columns(['default' => 2, 'md' => 4])
                    ->schema([
                        TextEntry::make('orders_count')
                            ->label(__('admin.customers.fields.orders_count'))
                            ->numeric()
                            ->size(TextSize::Large)
                            ->weight(FontWeight::Bold),
                        TextEntry::make('total_spent')
                            ->label(__('admin.customers.fields.total_spent'))
                            ->state(fn (User $record): float => (float) $record->total_spent)
                            ->formatStateUsing(fn (float $state): string => OrderLabels::money($state))
                            ->size(TextSize::Large)
                            ->weight(FontWeight::Bold)
                            ->color('primary'),
                        TextEntry::make('average_order')
                            ->label(__('admin.customers.fields.average_order'))
                            ->state(fn (User $record): float => $record->orders_count > 0 ? (float) $record->total_spent / $record->orders_count : 0)
                            ->formatStateUsing(fn (float $state): string => OrderLabels::money($state))
                            ->size(TextSize::Large),
                        TextEntry::make('last_order_at')
                            ->label(__('admin.customers.fields.last_order_at'))
                            ->since()
                            ->placeholder('—')
                            ->size(TextSize::Large),
                    ]),
            ]);
    }
}
