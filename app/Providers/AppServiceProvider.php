<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\User;
use App\Observers\OrderObserver;
use App\Observers\ReviewObserver;
use App\Services\NavigationBadges;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        JsonResource::withoutWrapping();
        Review::observe(ReviewObserver::class);
        Order::observe(OrderObserver::class);

        Gate::before(fn (User $user): ?bool => $user->isSuperAdmin() ? true : null);

        foreach ([Order::class, Review::class, Product::class, ProductVariant::class, Promotion::class] as $model) {
            $model::saved(fn () => NavigationBadges::flush());
            $model::deleted(fn () => NavigationBadges::flush());
        }
    }
}
