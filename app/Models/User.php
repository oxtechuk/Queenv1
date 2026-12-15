<?php

namespace App\Models;

use App\Services\AdminPermissions;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'role',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Lifetime spend (excluding cancelled and returned orders) that makes a customer VIP.
     */
    public const VIP_SPEND = 3000;

    /**
     * Days without an order after which a buying customer counts as inactive.
     */
    public const INACTIVE_AFTER_DAYS = 120;

    /**
     * @var list<string>
     */
    public const SEGMENTS = ['vip', 'loyal', 'new', 'inactive', 'prospect'];

    /**
     * @param  Builder<User>  $query
     */
    public function scopeCustomers(Builder $query): void
    {
        $query->where('role', 'customer');
    }

    /**
     * Adds `orders_count`, `total_spent` and `last_order_at` over revenue orders.
     *
     * @param  Builder<User>  $query
     */
    public function scopeWithOrderStats(Builder $query): void
    {
        $revenueOrders = fn (Builder $orders): Builder => $orders->whereNotIn('status', Order::NON_REVENUE_STATUSES);

        $query
            ->withCount(['orders as orders_count' => $revenueOrders])
            ->withSum(['orders as total_spent' => $revenueOrders], 'total')
            ->withMax(['orders as last_order_at' => $revenueOrders], 'created_at');
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeInSegment(Builder $query, string $segment): void
    {
        $revenueOrders = fn (string $aggregate): Builder => Order::query()
            ->selectRaw($aggregate)
            ->whereColumn('orders.user_id', 'users.id')
            ->whereNotIn('status', Order::NON_REVENUE_STATUSES);

        $count = $revenueOrders('COUNT(*)');
        $spent = $revenueOrders('COALESCE(SUM(total), 0)');
        $lastOrder = $revenueOrders('MAX(created_at)');
        $cutoff = now()->subDays(self::INACTIVE_AFTER_DAYS);

        match ($segment) {
            'prospect' => $query->where($count, 0),
            'vip' => $query->where($count, '>', 0)->where($spent, '>=', self::VIP_SPEND),
            'inactive' => $query->where($count, '>', 0)->where($spent, '<', self::VIP_SPEND)->where($lastOrder, '<', $cutoff),
            'loyal' => $query->where($count, '>=', 2)->where($spent, '<', self::VIP_SPEND)->where($lastOrder, '>=', $cutoff),
            'new' => $query->where($count, 1)->where($spent, '<', self::VIP_SPEND)->where($lastOrder, '>=', $cutoff),
            default => null,
        };
    }

    /**
     * Segment from the aggregates loaded by withOrderStats(); mirrors scopeInSegment().
     */
    public function segment(): string
    {
        $ordersCount = (int) ($this->orders_count ?? 0);
        $spent = (float) ($this->total_spent ?? 0);
        $lastOrderAt = $this->last_order_at ? Carbon::parse($this->last_order_at) : null;

        return match (true) {
            $ordersCount === 0 => 'prospect',
            $spent >= self::VIP_SPEND => 'vip',
            $lastOrderAt !== null && $lastOrderAt->lt(now()->subDays(self::INACTIVE_AFTER_DAYS)) => 'inactive',
            $ordersCount >= 2 => 'loyal',
            default => 'new',
        };
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Staff accounts need at least one role; permissions decide what they see.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && $this->roles()->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(AdminPermissions::SUPER_ADMIN);
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeStaff(Builder $query): void
    {
        $query->where('role', 'admin');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function wishlistProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'phone', 'role'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('admin');
    }
}
