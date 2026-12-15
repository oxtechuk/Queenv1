<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CartPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    /**
     * `items` and `phone` are optional; sending the cart items lets product- and
     * category-scoped coupons be checked, and the phone enables per-customer limits.
     */
    public function validateCoupon(Request $request, CartPricing $pricing): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'items' => ['sometimes', 'array', 'max:50'],
            'items.*.id' => ['required_with:items', 'integer'],
            'items.*.qty' => ['nullable', 'integer', 'min:1', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $lines = isset($data['items']) ? $pricing->linesFromItems($data['items']) : null;
        $subtotal = $lines !== null
            ? array_sum(array_map(fn (array $line): float => $line['unit_price'] * $line['qty'], $lines))
            : (float) $data['subtotal'];

        $result = $pricing->validateCoupon(
            $data['code'],
            $subtotal,
            $lines,
            $request->user('sanctum'),
            $data['phone'] ?? null,
        );

        return response()->json([
            'valid' => $result['valid'],
            'code' => $result['code'],
            'type' => $result['type'],
            'value' => $result['value'],
            'discount' => $result['discount'],
            'freeShipping' => $result['free_shipping'],
            'message' => $result['message'],
        ]);
    }
}
