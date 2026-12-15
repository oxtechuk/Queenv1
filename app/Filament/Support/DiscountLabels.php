<?php

namespace App\Filament\Support;

use App\Filament\Resources\Orders\OrderLabels;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * Labels and shared form fields for coupons and promotions.
 */
class DiscountLabels
{
    /**
     * @param  list<string>  $types
     * @return array<string, string>
     */
    public static function types(array $types): array
    {
        return collect($types)
            ->mapWithKeys(fn (string $type): array => [$type => __("admin.discounts.types.{$type}")])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public static function scopes(): array
    {
        return collect(['all', 'products', 'categories'])
            ->mapWithKeys(fn (string $scope): array => [$scope => __("admin.discounts.scopes.{$scope}")])
            ->all();
    }

    public static function state(string $state): string
    {
        return __("admin.discounts.states.{$state}");
    }

    public static function stateColor(string $state): string
    {
        return match ($state) {
            'live' => 'success',
            'scheduled' => 'info',
            'expired', 'exhausted' => 'danger',
            default => 'gray',
        };
    }

    /**
     * Short human summary such as "15%", "50.00 SAR", "Buy 2 get 1" or "Free shipping".
     */
    public static function summary(string $type, ?float $value, ?int $buy = null, ?int $get = null): string
    {
        return match ($type) {
            'percent' => rtrim(rtrim(number_format((float) $value, 2), '0'), '.').'%',
            'fixed' => OrderLabels::money($value),
            'buy_x_get_y' => __('admin.discounts.summary.buy_get', ['buy' => $buy, 'get' => $get]),
            default => __('admin.discounts.summary.free_shipping'),
        };
    }

    /**
     * Scope picker plus the product/category selects it reveals.
     *
     * @return list<ToggleButtons|Select>
     */
    public static function scopeFields(): array
    {
        return [
            ToggleButtons::make('applies_to')
                ->label(__('admin.discounts.fields.applies_to'))
                ->options(static::scopes())
                ->icons([
                    'all' => Heroicon::OutlinedGlobeAlt,
                    'products' => Heroicon::OutlinedSquares2x2,
                    'categories' => Heroicon::OutlinedFolder,
                ])
                ->default('all')
                ->inline()
                ->live()
                ->required(),
            Select::make('products')
                ->label(__('admin.discounts.fields.products'))
                ->relationship('products', 'name_ar')
                ->getOptionLabelFromRecordUsing(fn (Product $product): string => Localized::pick($product->name_ar, $product->name_en).' · '.$product->code)
                ->searchable(['name_ar', 'name_en', 'code'])
                ->multiple()
                ->visible(fn (Get $get): bool => $get('applies_to') === 'products')
                ->required(fn (Get $get): bool => $get('applies_to') === 'products'),
            Select::make('categories')
                ->label(__('admin.discounts.fields.categories'))
                ->relationship('categories', 'name_ar')
                ->getOptionLabelFromRecordUsing(fn (Category $category): string => Localized::pick($category->name_ar, $category->name_en))
                ->preload()
                ->multiple()
                ->visible(fn (Get $get): bool => $get('applies_to') === 'categories')
                ->required(fn (Get $get): bool => $get('applies_to') === 'categories'),
        ];
    }
}
