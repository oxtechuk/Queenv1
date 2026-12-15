<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CartPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Server-side cart totals using the same rules as checkout, so the storefront can
     * show promotions, coupon discounts and shipping before the order is placed.
     */
    public function quote(Request $request, CartPricing $pricing): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.color' => ['nullable'],
            'items.*.size' => ['nullable', 'string', 'max:50'],
            'couponCode' => ['nullable', 'string', 'max:50'],
            'cityId' => ['nullable', 'integer'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $quote = $pricing->quote(
            $pricing->linesFromItems($data['items']),
            $data['couponCode'] ?? null,
            $pricing->resolveCity($data['cityId'] ?? $data['city'] ?? null),
            $request->user('sanctum'),
            $data['phone'] ?? null,
        );

        $promotion = $quote['promotion'];
        $coupon = $quote['coupon'];

        return response()->json([
            'subtotal' => $quote['subtotal'],
            'promotion' => $promotion ? [
                'id' => $promotion->id,
                'name' => ['ar' => $promotion->name_ar, 'en' => $promotion->name_en],
                'badge' => ['ar' => $promotion->badge_ar, 'en' => $promotion->badge_en],
                'discount' => $quote['promotion_discount'],
            ] : null,
            'coupon' => $coupon ? [
                'code' => $coupon['code'],
                'valid' => $coupon['valid'],
                'discount' => $coupon['discount'],
                'message' => $coupon['message'],
            ] : null,
            'discount' => $quote['discount'],
            'freeShipping' => $quote['free_shipping'],
            'shipping' => $quote['shipping'],
            'total' => $quote['total'],
        ]);
    }
}
