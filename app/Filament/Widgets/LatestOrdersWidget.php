<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrdersWidget extends TableWidget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected static ?int $sort = 30;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    public static function canView(): bool
    {
        return static::staffCan('orders.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.dashboard.widgets.latest_orders'))
            ->query(Order::query()->latest()->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('number')
                    ->label(__('admin.orders.fields.number'))
                    ->fontFamily('mono')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Order $record): string => $record->created_at?->locale(app()->getLocale())->diffForHumans() ?? ''),
                TextColumn::make('customer_name')
                    ->label(__('admin.orders.fields.customer'))
                    ->description(fn (Order $record): ?string => $record->city_name),
                TextColumn::make('total')
                    ->label(__('admin.orders.fields.total'))
                    ->formatStateUsing(fn (float $state): string => OrderLabels::money($state)),
                TextColumn::make('status')
                    ->label(__('admin.orders.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderLabels::status($state))
                    ->color(fn (string $state): string => OrderLabels::statusColor($state)),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]));
    }
}
