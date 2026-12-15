<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Support\DiscountLabels;
use App\Filament\Support\Localized;
use App\Models\Coupon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withSum('usages', 'discount'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('admin.discounts.fields.code'))
                    ->fontFamily('mono')
                    ->weight(FontWeight::Bold)
                    ->description(fn (Coupon $record): ?string => Localized::pick($record->description_ar, $record->description_en) ?: null)
                    ->copyable()
                    ->searchable(),
                TextColumn::make('value')
                    ->label(__('admin.discounts.fields.value'))
                    ->formatStateUsing(fn (Coupon $record): string => DiscountLabels::summary($record->type, $record->value))
                    ->description(fn (Coupon $record): ?string => $record->applies_to !== 'all' ? __("admin.discounts.scopes.{$record->applies_to}") : null)
                    ->badge()
                    ->color('gold'),
                TextColumn::make('used_count')
                    ->label(__('admin.discounts.fields.used_count'))
                    ->formatStateUsing(fn (int $state, Coupon $record): string => $record->max_uses ? "{$state} / {$record->max_uses}" : (string) $state)
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('usages_sum_discount')
                    ->label(__('admin.discounts.fields.total_discount'))
                    ->formatStateUsing(fn (?float $state): string => OrderLabels::money($state))
                    ->placeholder(OrderLabels::money(0))
                    ->sortable(),
                TextColumn::make('state')
                    ->label(__('admin.discounts.fields.state'))
                    ->state(fn (Coupon $record): string => $record->state())
                    ->formatStateUsing(fn (string $state): string => DiscountLabels::state($state))
                    ->badge()
                    ->color(fn (string $state): string => DiscountLabels::stateColor($state)),
                TextColumn::make('ends_at')
                    ->label(__('admin.discounts.fields.ends_at'))
                    ->dateTime('Y-m-d')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->disabled(fn (): bool => ! CouponResource::userCan('update'))
                    ->label(__('admin.discounts.fields.is_active')),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('admin.discounts.fields.type'))
                    ->options(DiscountLabels::types(['percent', 'fixed', 'free_shipping'])),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
