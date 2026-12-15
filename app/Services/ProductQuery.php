<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductQuery
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->where('status', 'active')
            ->with(['fabric', 'categories', 'variants.color', 'variants.size', 'images.color']);

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? 'featured');

        $perPage = (int) ($filters['perPage'] ?? 12);
        $perPage = max(1, min(100, $perPage));
        $page = max(1, (int) ($filters['page'] ?? 1));

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        $category = $filters['category'] ?? null;
        if ($category === 'sale') {
            $query->where(fn (Builder $sale) => $sale
                ->where(fn (Builder $compare) => $compare->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'price'))
                ->orWhere(fn (Builder $scheduled) => $scheduled->onSale()));
        } elseif ($category === 'new') {
            $query->where('is_new', true);
        } elseif ($category) {
            $query->whereHas('categories', fn (Builder $q) => $q->where('slug', $category));
        }

        if (! empty($filters['q'])) {
            $term = trim((string) $filters['q']);
            $query->where(function (Builder $q) use ($term) {
                $like = '%'.$term.'%';
                $q->where('name_ar', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('fabric', fn (Builder $f) => $f->where('name_ar', 'like', $like))
                    ->orWhereHas('categories', fn (Builder $c) => $c
                        ->where('name_ar', 'like', $like)
                        ->orWhere('name_en', 'like', $like));
            });
        }

        if (! empty($filters['fabric'])) {
            $fabric = trim((string) $filters['fabric']);
            $query->whereHas('fabric', fn (Builder $f) => $f->where('name_ar', $fabric));
        }

        $colors = $this->parseCsv($filters['colors'] ?? null);
        if ($colors !== []) {
            $query->whereHas('variants.color', fn (Builder $c) => $c->whereIn('key', $colors));
        }

        $sizes = $this->parseCsv($filters['sizes'] ?? null);
        if ($sizes !== []) {
            $query->whereHas('variants.size', fn (Builder $s) => $s->whereIn('label', $sizes));
        }

        if (isset($filters['maxPrice']) && $filters['maxPrice'] !== '') {
            $query->where('price', '<=', (float) $filters['maxPrice']);
        }

        $ids = array_values(array_filter(array_map('intval', $this->parseCsv($filters['ids'] ?? null))));
        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }
    }

    protected function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'best' => $query->orderByDesc('sales_count')->orderByDesc('reviews_count'),
            'newest' => $query->orderByDesc('is_new')->orderByDesc('id'),
            'price-asc' => $query->orderBy('price')->orderBy('id'),
            'price-desc' => $query->orderByDesc('price')->orderBy('id'),
            'name-asc' => $query->orderBy('name_ar'),
            default => $query->orderByRaw('featured_order IS NULL, featured_order ASC')->orderBy('id'),
        };
    }

    protected function parseCsv(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value)));
        }
        if (is_string($value) && trim($value) !== '') {
            return array_values(array_filter(array_map('trim', explode(',', $value))));
        }

        return [];
    }
}
