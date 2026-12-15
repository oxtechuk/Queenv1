<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\UsesSalesPeriod;
use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\Localized;
use Filament\Widgets\Widget;

class TopProductsWidget extends Widget
{
    /**
     * Rendered with the dashboard instead of one extra HTTP request per widget.
     */
    protected static ?bool $isLazyLoaded = false;

    use UsesSalesPeriod;

    protected string $view = 'filament.widgets.top-products-widget';

    protected static ?int $sort = 20;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    public static function canView(): bool
    {
        return static::staffCan('reports.view') || static::staffCan('products.view');
    }

    /**
     * @return array{products: list<array{name: string, code: string, image: string, quantity: int, revenue: string, share: float, url: ?string}>}
     */
    protected function getViewData(): array
    {
        $rows = $this->period()->topProducts(6);
        $maxQuantity = max(1, (int) $rows->max('quantity'));
        $canOpen = static::staffCan('products.update');

        return [
            'products' => $rows->map(fn (array $row): array => [
                'name' => $row['product'] ? Localized::pick($row['product']->name_ar, $row['product']->name_en) : $row['name'],
                'code' => $row['code'],
                'image' => $row['product']?->primaryImage ? url($row['product']->primaryImage->url) : asset('images/admin/product-placeholder.svg'),
                'quantity' => $row['quantity'],
                'revenue' => OrderLabels::money($row['revenue']),
                'share' => round($row['quantity'] / $maxQuantity * 100, 1),
                'url' => $canOpen && $row['product'] && ! $row['product']->trashed()
                    ? ProductResource::getUrl('edit', ['record' => $row['product']])
                    : null,
            ])->all(),
        ];
    }
}
