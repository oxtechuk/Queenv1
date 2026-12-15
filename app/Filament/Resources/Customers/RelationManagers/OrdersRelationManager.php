<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.customers.sections.orders');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label(__('admin.orders.fields.number'))
                    ->fontFamily('mono')
                    ->weight(FontWeight::SemiBold),
                TextColumn::make('created_at')
                    ->label(__('admin.orders.fields.created_at'))
                    ->date(),
                TextColumn::make('total')
                    ->label(__('admin.orders.fields.total'))
                    ->formatStateUsing(fn (float $state): string => OrderLabels::money($state)),
                TextColumn::make('payment_status')
                    ->label(__('admin.orders.fields.payment_status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderLabels::paymentStatus($state))
                    ->color(fn (string $state): string => OrderLabels::paymentStatusColor($state)),
                TextColumn::make('status')
                    ->label(__('admin.orders.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderLabels::status($state))
                    ->color(fn (string $state): string => OrderLabels::statusColor($state)),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
