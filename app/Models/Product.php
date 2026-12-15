<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Product extends Model
{
    use LogsActivity, SoftDeletes;

    /**
     * Total units across all variants at or below which a product counts as low on stock.
     */
    public const LOW_STOCK_THRESHOLD = 5;

    protected $fillable = [
        'code',
        'slug',
        'name_ar',
        'name_en',
        'description',
        'description_en',
        'care',
        'care_en',
        'kind',
        'fabric_id',
        'price',
        'compare_at_price',
        'sale_price',
        'sale_starts_at',
        'sale_ends_at',
        'has_trim',
        'is_new',
        'featured_order',
        'sales_count',
        'rating_avg',
        'reviews_count',
        'status',
        'meta_title',
        'meta_title_en',
        'meta_description',
        'meta_description_en',
    ];

    protected function casts(): array
    {
        return [
            'care' => 'array',
            'care_en' => 'array',
            'price' => 'float',
            'compare_at_price' => 'float',
            'sale_price' => 'float',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'has_trim' => 'boolean',
            'is_new' => 'boolean',
            'featured_order' => 'integer',
            'sales_count' => 'integer',
            'rating_avg' => 'float',
            'reviews_count' => 'integer',
        ];
    }

    public function fabric(): BelongsTo
    {
        return $this->belongsTo(Fabric::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class);
    }

    public function coupons(): BelongsToMany
    {
        return $this->belongsToMany(Coupon::class);
    }

    /**
     * Products whose total stock across all variants meets the comparison.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeWhereTotalStock(Builder $query, string $operator, int $value): void
    {
        $query->where(
            ProductVariant::query()
                ->selectRaw('COALESCE(SUM(stock), 0)')
                ->whereColumn('product_variants.product_id', 'products.id'),
            $operator,
            $value,
        );
    }

    /**
     * Products whose total stock is above zero but at or below the low-stock threshold.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereTotalStock('>', 0)->whereTotalStock('<=', self::LOW_STOCK_THRESHOLD);
    }

    /**
     * Products with a sale price that applies right now.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeOnSale(Builder $query): void
    {
        $now = now();

        $query->whereNotNull('sale_price')
            ->whereColumn('sale_price', '<', 'price')
            ->where(fn (Builder $query) => $query->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', $now))
            ->where(fn (Builder $query) => $query->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>=', $now));
    }

    /**
     * The price customers pay right now, before variant overrides and cart discounts.
     */
    public function currentPrice(): float
    {
        return $this->isOnSale() ? (float) $this->sale_price : (float) $this->price;
    }

    /**
     * Whether a scheduled sale price applies at the given moment.
     */
    public function isOnSale(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        if ($this->sale_price === null || $this->sale_price >= $this->price) {
            return false;
        }

        if ($this->sale_starts_at && $this->sale_starts_at->gt($at)) {
            return false;
        }

        return ! ($this->sale_ends_at && $this->sale_ends_at->lt($at));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()->logExcept(['sales_count', 'rating_avg', 'reviews_count'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('admin');
    }
}
