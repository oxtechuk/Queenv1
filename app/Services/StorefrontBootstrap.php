<?php

namespace App\Services;

use App\Http\Controllers\Api\SettingsController;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductCollection;
use App\Http\Resources\ReviewResource;
use App\Models\Category;
use App\Models\Review;
use Illuminate\Support\Facades\Cache;

class StorefrontBootstrap
{
    public const CACHE_KEY = 'storefront:bootstrap:v1';

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Builds the critical storefront bootstrap payload cached in Laravel and busted on admin edits.
     *
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function (): array {
            $productQuery = app(ProductQuery::class);

            $categories = Category::query()
                ->where('is_active', true)
                ->with([
                    'products' => fn ($q) => $q
                        ->where('status', 'active')
                        ->orderBy('featured_order')
                        ->orderBy('id')
                        ->with(['images' => fn ($iq) => $iq->orderBy('sort_order')]),
                ])
                ->orderBy('sort_order')
                ->get();

            $reviews = Review::query()
                ->with('product')
                ->where('is_approved', true)
                ->latest('created_at')
                ->limit(12)
                ->get();

            $toArray = static fn (mixed $res): mixed => json_decode(
                json_encode($res, JSON_UNESCAPED_UNICODE),
                true
            );

            return [
                'settings' => SettingsController::buildSettings(),
                'categories' => $toArray(CategoryResource::collection($categories)),
                'menu' => SettingsController::buildMenu(),
                'colors' => SettingsController::buildColors(),
                'sizes' => SettingsController::buildSizes(),
                'banners' => SettingsController::buildBanners(),
                'reels' => SettingsController::buildReels(),
                'reviews' => $toArray(ReviewResource::collection($reviews)),
                'homeNew' => $toArray(new ProductCollection($productQuery->paginate(['category' => 'new', 'perPage' => 7]))),
                'homeBest' => $toArray(new ProductCollection($productQuery->paginate(['category' => 'best-sellers', 'sort' => 'best', 'perPage' => 8]))),
                'homeHijab' => $toArray(new ProductCollection($productQuery->paginate(['category' => 'hijab', 'perPage' => 4]))),
                'homeSale' => $toArray(new ProductCollection($productQuery->paginate(['category' => 'sale', 'perPage' => 4]))),
            ];
        });
    }
}
