<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, LogsActivity;

    /**
     * Statuses whose amounts do not count as revenue or customer spend.
     *
     * @var list<string>
     */
    public const NON_REVENUE_STATUSES = ['cancelled', 'returned'];

    /**
     * Optional note recorded in the status timeline with the next save; not persisted on the order.
     */
    public ?string $statusChangeNote = null;

    protected $fillable = [
        'number',
        'user_id',
        'customer_name',
        'phone',
        'email',
        'city_id',
        'city_name',
        'address',
        'notes',
        'payment_method',
        'payment_status',
        'status',
        'subtotal',
        'discount',
        'shipping',
        'total',
        'currency',
        'coupon_code',
        'promotion_id',
        'promotion_discount',
        'coupon_discount',
        'tracking_number',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'discount' => 'float',
            'shipping' => 'float',
            'total' => 'float',
            'promotion_discount' => 'float',
            'coupon_discount' => 'float',
        ];
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(ShippingCity::class, 'city_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function couponUsage(): HasOne
    {
        return $this->hasOne(CouponUsage::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'payment_status', 'tracking_number', 'customer_name', 'phone', 'email', 'city_name', 'address', 'notes'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('admin');
    }
}
