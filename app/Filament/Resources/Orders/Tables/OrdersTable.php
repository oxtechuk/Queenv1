<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Support\Localized;
use App\Models\Order;
use App\Models\ShippingCity;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withSum('items', 'qty'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label(__('admin.orders.fields.number'))
                    ->weight(FontWeight::SemiBold)
                    ->fontFamily('mono')
                    ->description(fn (Order $record): string => $record->created_at?->locale(app()->getLocale())->diffForHumans() ?? '')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('customer_name')
                    ->label(__('admin.orders.fields.customer'))
                    ->description(fn (Order $record): string => $record->phone)
                    ->searchable(['customer_name', 'phone', 'email']),
                TextColumn::make('city_name')
                    ->label(__('admin.orders.fields.city'))
                    ->icon(Heroicon::OutlinedMapPin)
                    ->toggleable(),
                TextColumn::make('items_sum_qty')
                    ->label(__('admin.orders.fields.items_count'))
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('total')
                    ->label(__('admin.orders.fields.total'))
                    ->formatStateUsing(fn (float $state): string => OrderLabels::money($state))
                    ->description(fn (Order $record): ?string => $record->coupon_code)
                    ->weight(FontWeight::SemiBold)
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label(__('admin.orders.fields.payment_method'))
                    ->formatStateUsing(fn (string $state): string => OrderLabels::paymentMethod($state))
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('payment_status')
                    ->label(__('admin.orders.fields.payment_status'))
                    ->formatStateUsing(fn (string $state): string => OrderLabels::paymentStatus($state))
                    ->badge()
                    ->color(fn (string $state): string => OrderLabels::paymentStatusColor($state)),
                TextColumn::make('status')
                    ->label(__('admin.orders.fields.status'))
                    ->formatStateUsing(fn (string $state): string => OrderLabels::status($state))
                    ->badge()
                    ->icon(fn (string $state): Heroicon => OrderLabels::statusIcon($state))
                    ->color(fn (string $state): string => OrderLabels::statusColor($state)),
                TextColumn::make('tracking_number')
                    ->label(__('admin.orders.fields.tracking_number'))
                    ->fontFamily('mono')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('admin.orders.fields.created_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('payment_status')
                    ->label(__('admin.orders.fields.payment_status'))
                    ->options(OrderLabels::paymentStatuses()),
                SelectFilter::make('payment_method')
                    ->label(__('admin.orders.fields.payment_method'))
                    ->options(OrderLabels::paymentMethods())
                    ->multiple(),
                SelectFilter::make('city_id')
                    ->label(__('admin.orders.fields.city'))
                    ->relationship('city', 'name_ar')
                    ->getOptionLabelFromRecordUsing(fn (ShippingCity $city): string => Localized::pick($city->name_ar, $city->name_en))
                    ->searchable()
                    ->preload(),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label(__('admin.orders.fields.from'))->native(false),
                        DatePicker::make('until')->label(__('admin.orders.fields.until'))->native(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('invoice')
                        ->label(__('admin.orders.actions.invoice'))
                        ->icon(Heroicon::OutlinedPrinter)
                        ->url(fn (Order $record): string => route('admin.orders.invoice', $record))
                        ->openUrlInNewTab(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->poll('60s');
    }
}
