<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;

class PromotionController extends Controller
{
    /**
     * Running promotions for storefront badges and flash-sale countdowns.
     */
    public function __invoke(): JsonResponse
    {
        $promotions = Promotion::query()
            ->running()
            ->with(['products:id', 'categories:id,slug'])
            ->orderByDesc('priority')
            ->get()
            ->map(fn (Promotion $promotion): array => [
                'id' => $promotion->id,
                'name' => ['ar' => $promotion->name_ar, 'en' => $promotion->name_en],
                'description' => ['ar' => $promotion->description_ar, 'en' => $promotion->description_en],
                'badge' => ['ar' => $promotion->badge_ar, 'en' => $promotion->badge_en],
                'type' => $promotion->type,
                'value' => $promotion->value,
                'buyQuantity' => $promotion->buy_quantity,
                'getQuantity' => $promotion->get_quantity,
                'minSubtotal' => $promotion->min_subtotal,
                'appliesTo' => $promotion->applies_to,
                'productIds' => $promotion->products->modelKeys(),
                'categories' => $promotion->categories->pluck('slug')->values(),
                'isFlashSale' => $promotion->is_flash_sale,
                'endsAt' => $promotion->ends_at?->toIso8601String(),
            ]);

        return response()->json($promotions);
    }
}
