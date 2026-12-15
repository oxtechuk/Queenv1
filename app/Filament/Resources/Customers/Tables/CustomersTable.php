<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderLabels;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->description(__('admin.customers.hint_guests'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.customers.fields.name'))
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (User $record): ?string => $record->email)
                    ->searchable(['name', 'email', 'phone']),
                TextColumn::make('phone')
                    ->label(__('admin.customers.fields.phone'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->copyable(),
                TextColumn::make('segment')
                    ->label(__('admin.customers.fields.segment'))
                    ->state(fn (User $record): string => $record->segment())
                    ->formatStateUsing(fn (string $state): string => CustomerResource::segmentOptions()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => CustomerResource::segmentColor($state)),
                TextColumn::make('orders_count')
                    ->label(__('admin.customers.fields.orders_count'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('total_spent')
                    ->label(__('admin.customers.fields.total_spent'))
                    ->formatStateUsing(fn (?float $state): string => OrderLabels::money($state))
                    ->placeholder(OrderLabels::money(0))
                    ->weight(FontWeight::SemiBold)
                    ->sortable(),
                TextColumn::make('last_order_at')
                    ->label(__('admin.customers.fields.last_order_at'))
                    ->since()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('admin.customers.fields.joined_at'))
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('segment')
                    ->label(__('admin.customers.fields.segment'))
                    ->options(CustomerResource::segmentOptions())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->inSegment($data['value'])
                        : $query),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
            ]);
    }
}
