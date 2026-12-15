<?php

namespace App\Services;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Builds the color x size matrix of variants for a product, skipping
 * combinations that already exist so it can be run repeatedly.
 */
class ProductVariantGenerator
{
    /**
     * @param  list<int>  $colorIds
     * @param  list<int>  $sizeIds
     * @return int Number of variants created.
     */
    public function generate(Product $product, array $colorIds, array $sizeIds, int $stock = 0, ?float $priceOverride = null): int
    {
        $colors = Color::query()->whereKey($colorIds)->get();
        $sizes = Size::query()->whereKey($sizeIds)->get();

        $existing = $product->variants()
            ->get(['color_id', 'size_id'])
            ->map(fn (ProductVariant $variant): string => $variant->color_id.'-'.$variant->size_id)
            ->flip();

        $created = 0;

        DB::transaction(function () use ($product, $colors, $sizes, $existing, $stock, $priceOverride, &$created): void {
            foreach ($colors as $color) {
                foreach ($sizes as $size) {
                    if ($existing->has($color->id.'-'.$size->id)) {
                        continue;
                    }

                    $product->variants()->create([
                        'color_id' => $color->id,
                        'size_id' => $size->id,
                        'sku' => $this->uniqueSku($product, $color, $size),
                        'stock' => max(0, $stock),
                        'price_override' => $priceOverride,
                    ]);

                    $created++;
                }
            }
        });

        return $created;
    }

    protected function uniqueSku(Product $product, Color $color, Size $size): string
    {
        $base = Str::upper(implode('-', array_filter([
            Str::slug($product->code),
            Str::slug($color->key),
            Str::slug($size->label),
        ])));

        $sku = $base;
        $suffix = 2;

        while (ProductVariant::query()->where('sku', $sku)->exists()) {
            $sku = $base.'-'.$suffix++;
        }

        return $sku;
    }
}
