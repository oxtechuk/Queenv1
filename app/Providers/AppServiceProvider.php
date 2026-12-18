<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Color;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Size;
use App\Models\User;
use App\Models\VideoReel;
use App\Observers\OrderObserver;
use App\Observers\ReviewObserver;
use App\Services\ImageOptimizer;
use App\Services\NavigationBadges;
use App\Services\StorefrontBootstrap;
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

        foreach ([
            Product::class, ProductImage::class, ProductVariant::class, Category::class,
            Banner::class, VideoReel::class, Review::class, MenuItem::class,
            Color::class, Size::class, Setting::class,
        ] as $model) {
            $model::saved(fn () => StorefrontBootstrap::forget());
            $model::deleted(fn () => StorefrontBootstrap::forget());
        }

        Banner::saved(function (Banner $banner): void {
            foreach (['image', 'image_mobile'] as $col) {
                if (! empty($banner->{$col})) {
                    ImageOptimizer::optimizePublicDiskPath($banner->{$col});
                }
            }
        });

        Category::saved(function (Category $category): void {
            foreach (['image', 'hero_image'] as $col) {
                if (! empty($category->{$col})) {
                    ImageOptimizer::optimizePublicDiskPath($category->{$col});
                }
            }
        });

        VideoReel::saved(function (VideoReel $reel): void {
            if (! empty($reel->poster_image)) {
                ImageOptimizer::optimizePublicDiskPath($reel->poster_image);
            }
        });
    }
}
