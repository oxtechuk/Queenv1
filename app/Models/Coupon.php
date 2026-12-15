<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = [
        'code',
        'description_ar',
        'description_en',
        'type',
        'value',
        'min_subtotal',
        'max_discount',
        'max_uses',
        'per_customer_limit',
        'first_order_only',
        'applies_to',
        'used_count',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'min_subtotal' => 'float',
            'max_discount' => 'float',
            'max_uses' => 'integer',
            'per_customer_limit' => 'integer',
            'first_order_only' => 'boolean',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Coupon $coupon): void {
            $coupon->code = strtoupper(trim((string) $coupon->code));

            if ($coupon->type === 'free_shipping' || $coupon->value === null) {
                $coupon->value = 0;
            }
        });
    }

    /**
     * One of: live, scheduled, expired, exhausted, off.
     */
    public function state(): string
    {
        $now = now();

        return match (true) {
            ! $this->is_active => 'off',
            $this->starts_at !== null && $this->starts_at->gt($now) => 'scheduled',
            $this->ends_at !== null && $this->ends_at->lt($now) => 'expired',
            $this->max_uses !== null && $this->used_count >= $this->max_uses => 'exhausted',
            default => 'live',
        };
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()->logExcept(['used_count'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('admin');
    }
}
