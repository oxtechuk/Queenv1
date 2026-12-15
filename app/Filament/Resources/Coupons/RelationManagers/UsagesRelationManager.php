<?php

namespace App\Filament\Resources\Coupons\RelationManagers;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\CouponUsage;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UsagesRelationManager extends RelationManager
{
    protected static string $relationship = 'usages';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.discounts.sections.usages');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('order'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.number')
                    ->label(__('admin.orders.fields.number'))
                    ->fontFamily('mono'),
                TextColumn::make('order.customer_name')
                    ->label(__('admin.orders.fields.customer'))
                    ->description(fn (CouponUsage $record): ?string => $record->phone),
                TextColumn::make('order.total')
                    ->label(__('admin.orders.fields.total'))
                    ->formatStateUsing(fn (?float $state): string => OrderLabels::money($state)),
                TextColumn::make('discount')
                    ->label(__('admin.orders.fields.discount'))
                    ->formatStateUsing(fn (float $state): string => OrderLabels::money($state))
                    ->color('danger'),
                TextColumn::make('created_at')
                    ->label(__('admin.orders.fields.created_at'))
                    ->dateTime('Y-m-d H:i'),
            ])
            ->recordUrl(fn (CouponUsage $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null);
    }
}
