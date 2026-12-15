<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\Localized;
use App\Models\Product;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockWidget extends TableWidget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected static ?int $sort = 31;

    public static function canView(): bool
    {
        return static::staffCan('products.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.dashboard.widgets.low_stock'))
            ->query(Product::query()
                ->where('status', 'active')
                ->whereTotalStock('<=', Product::LOW_STOCK_THRESHOLD)
                ->with('primaryImage')
                ->withSum('variants', 'stock')
                ->orderBy('variants_sum_stock')
                ->limit(8))
            ->paginated(false)
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('')
                    ->state(fn (Product $record): ?string => $record->primaryImage ? url($record->primaryImage->url) : null)
                    ->defaultImageUrl(asset('images/admin/product-placeholder.svg'))
                    ->imageSize(36)
                    ->extraImgAttributes(['class' => 'qs-product-thumb']),
                TextColumn::make('name_ar')
                    ->label(__('admin.products.fields.product'))
                    ->state(fn (Product $record): string => Localized::pick($record->name_ar, $record->name_en))
                    ->description(fn (Product $record): string => $record->code),
                TextColumn::make('variants_sum_stock')
                    ->label(__('admin.products.fields.stock'))
                    ->state(fn (Product $record): int => (int) $record->variants_sum_stock)
                    ->badge()
                    ->color(fn (int $state): string => $state === 0 ? 'danger' : 'warning'),
            ])
            ->recordUrl(fn (Product $record): ?string => ProductResource::userCan('update')
                ? ProductResource::getUrl('edit', ['record' => $record])
                : null);
    }
}
