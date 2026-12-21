<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Color;
use App\Models\MenuItem;
use App\Models\ShippingCity;
use App\Models\Size;
use App\Models\VideoReel;
use App\Services\StoreSettings;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function settings(): JsonResponse
    {
        return response()->json(self::buildSettings());
    }

    /**
     * @return array<string, mixed>
     */
    public static function buildSettings(): array
    {
        $settings = StoreSettings::get();
        $settings['logo'] = Banner::resolveUrl($settings['logo'] ?? null);
        $settings['logoTransparent'] = Banner::resolveUrl($settings['logoTransparent'] ?? null);
        $settings['logoFooter'] = Banner::resolveUrl($settings['logoFooter'] ?? null);
        $settings['logoAdminSidebar'] = Banner::resolveUrl($settings['logoAdminSidebar'] ?? null);
        $settings['logoAdminLogin'] = Banner::resolveUrl($settings['logoAdminLogin'] ?? null);
        $settings['currencyCode'] = strtoupper((string) config('services.currency_code', 'AED'));
        $settings['stripePublishableKey'] = config('services.stripe.publishable_key') ?: null;

        return $settings;
    }

    public function menu(): JsonResponse
    {
        return response()->json(self::buildMenu());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function buildMenu(): array
    {
        $items = MenuItem::query()
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('sort_order')
            ->get();

        return $items->map(function (MenuItem $item) {
            $row = [
                'label' => $item->label,
                'to' => $item->url,
            ];
            if ($item->highlight) {
                $row['highlight'] = true;
            }
            if ($item->children->isNotEmpty()) {
                $row['mega'] = $item->children
                    ->groupBy(fn (MenuItem $child) => $child->column_title ?: 'روابط')
                    ->map(fn ($group, $title) => [
                        'title' => $title,
                        'links' => $group->map(fn (MenuItem $link) => [
                            'label' => $link->label,
                            'to' => $link->url,
                        ])->values()->all(),
                    ])
                    ->values()
                    ->all();
            }

            return $row;
        })->values()->all();
    }

    public function banners(): JsonResponse
    {
        return response()->json(self::buildBanners());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function buildBanners(): array
    {
        $now = now();

        return Banner::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Banner $b) => [
                'id' => $b->id,
                'image' => Banner::resolveUrl($b->image),
                'imageMobile' => Banner::resolveUrl($b->image_mobile ?? $b->image),
                'video' => Banner::resolveUrl($b->video),
                'alt' => $b->alt,
                'link' => $b->link,
                'title' => ['ar' => $b->title_ar, 'en' => $b->title_en],
                'subtitle' => ['ar' => $b->subtitle_ar, 'en' => $b->subtitle_en],
                'cta' => ['ar' => $b->cta_ar, 'en' => $b->cta_en],
            ])
            ->values()
            ->all();
    }

    public function reels(): JsonResponse
    {
        return response()->json(self::buildReels());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function buildReels(): array
    {
        return VideoReel::query()
            ->where('is_active', true)
            ->with([
                'product' => fn ($q) => $q->where('status', 'active')
                    ->with(['primaryImage', 'variants.color']),
            ])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(function (VideoReel $reel): array {
                $source = $reel->resolvedSource();
                $product = $reel->product;
                $firstColor = $product?->variants?->pluck('color')->filter()->sortBy('sort_order')->first();
                $price = $product?->currentPrice();
                $compareAt = $product?->isOnSale()
                    ? (float) $product->price
                    : ($product?->compare_at_price !== null ? (float) $product->compare_at_price : null);

                return [
                    'id' => $reel->id,
                    'title' => $reel->title_ar ?: $reel->title_en ?: ($product?->name_ar ?? ''),
                    'titleEn' => $reel->title_en ?: $reel->title_ar ?: ($product?->name_en ?: $product?->name_ar ?? ''),
                    'sourceType' => $source['sourceType'],
                    'videoUrl' => $source['videoUrl'],
                    'embedUrl' => $source['embedUrl'],
                    'originalUrl' => $reel->video_url,
                    'poster' => $reel->resolvedPosterUrl(),
                    'product' => $product ? [
                        'id' => $product->id,
                        'slug' => $product->slug,
                        'name' => $product->name_ar,
                        'nameEn' => $product->name_en ?: $product->name_ar,
                        'price' => $price,
                        'compareAt' => $compareAt,
                        'image' => $product->primaryImage?->url,
                        'kind' => $product->kind,
                        'trim' => (bool) $product->has_trim,
                        'color' => $firstColor ? [
                            'key' => $firstColor->key,
                            'name' => $firstColor->name_ar,
                            'hex' => $firstColor->hex,
                        ] : null,
                    ] : null,
                ];
            })
            ->values()
            ->all();
    }

    public function colors(): JsonResponse
    {
        return response()->json(self::buildColors());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function buildColors(): array
    {
        return Color::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Color $c) => [
                'key' => $c->key,
                'name' => $c->name_ar,
                'nameEn' => $c->name_en ?: $c->name_ar,
                'hex' => $c->hex,
            ])
            ->values()
            ->all();
    }

    public function sizes(): JsonResponse
    {
        return response()->json(self::buildSizes());
    }

    /**
     * @return array<int, string>
     */
    public static function buildSizes(): array
    {
        return Size::query()
            ->where('label', '!=', 'مقاس واحد')
            ->orderBy('sort_order')
            ->pluck('label')
            ->values()
            ->all();
    }

    public function cities(): JsonResponse
    {
        $cities = ShippingCity::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (ShippingCity $c) => [
                'id' => $c->id,
                'name' => $c->name_ar,
                'nameEn' => $c->name_en ?: $c->name_ar,
                'country' => $c->country,
                'rate' => (float) $c->rate,
                'freeOver' => $c->free_over !== null ? (float) $c->free_over : null,
                'etaDays' => $c->eta_days,
            ]);

        return response()->json($cities);
    }
}
