<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variants = $this->variants;

        $colors = $variants
            ->pluck('color')
            ->filter()
            ->unique('id')
            ->sortBy('sort_order')
            ->values()
            ->map(fn ($color) => [
                'key' => $color->key,
                'name' => $color->name_ar,
                'nameEn' => $color->name_en ?: $color->name_ar,
                'hex' => $color->hex,
            ]);

        $sizes = $variants
            ->pluck('size')
            ->filter()
            ->unique('id')
            ->sortBy('sort_order')
            ->pluck('label')
            ->values();

        return [
            'id' => $this->id,
            'code' => $this->code,
            'slug' => $this->slug,
            'name' => $this->name_ar,
            'nameEn' => $this->name_en ?: $this->name_ar,
            'categories' => $this->categories->pluck('slug')->values(),
            'kind' => $this->kind,
            'fabric' => $this->fabric?->name_ar ?? '',
            'fabricEn' => $this->fabric?->name_en ?: ($this->fabric?->name_ar ?? ''),
            'price' => $this->currentPrice(),
            'compareAt' => $this->isOnSale()
                ? (float) $this->price
                : ($this->compare_at_price !== null ? (float) $this->compare_at_price : null),
            'saleEndsAt' => $this->isOnSale() ? $this->sale_ends_at?->toIso8601String() : null,
            'colors' => $colors,
            'sizes' => $sizes,
            'trim' => (bool) $this->has_trim,
            'rating' => (float) $this->rating_avg,
            'reviews' => (int) $this->reviews_count,
            'isNew' => (bool) $this->is_new,
            'stock' => (int) $variants->sum('stock'),
            'description' => $this->description ?? '',
            'care' => $this->care ?? [],
            'images' => $this->images->map(fn ($img) => [
                'url' => $img->url,
                'color' => $img->color?->key,
                'type' => $img->type,
                'alt' => $img->alt ?? $this->name_ar,
            ])->values(),
            'variants' => $variants->map(fn ($v) => [
                'id' => $v->id,
                'sku' => $v->sku,
                'color' => $v->color?->key,
                'size' => $v->size?->label,
                'stock' => (int) $v->stock,
                'price' => $v->price_override !== null ? (float) $v->price_override : null,
            ])->values(),
        ];
    }
}
