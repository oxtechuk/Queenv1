<?php

namespace App\Models;

use Database\Factories\PromotionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Promotion extends Model
{
    /** @use HasFactory<PromotionFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'type',
        'value',
        'max_discount',
        'min_subtotal',
        'buy_quantity',
        'get_quantity',
        'applies_to',
        'badge_ar',
        'badge_en',
        'is_flash_sale',
        'combinable_with_coupons',
        'priority',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'max_discount' => 'float',
            'min_subtotal' => 'float',
            'buy_quantity' => 'integer',
            'get_quantity' => 'integer',
            'is_flash_sale' => 'boolean',
            'combinable_with_coupons' => 'boolean',
            'priority' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * One of: live, scheduled, expired, off.
     */
    public function state(): string
    {
        $now = now();

        return match (true) {
            ! $this->is_active => 'off',
            $this->starts_at !== null && $this->starts_at->gt($now) => 'scheduled',
            $this->ends_at !== null && $this->ends_at->lt($now) => 'expired',
            default => 'live',
        };
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Promotions that are switched on and inside their scheduled window.
     *
     * @param  Builder<Promotion>  $query
     */
    public function scopeRunning(Builder $query): void
    {
        $now = now();

        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('admin');
    }
}
