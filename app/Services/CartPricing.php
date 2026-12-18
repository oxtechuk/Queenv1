<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\ShippingCity;
use App\Models\User;

/**
 * Server-side cart pricing: unit prices, automatic promotions, coupon rules and shipping.
 *
 * @phpstan-type CartLine array{product_id: int, category_ids: list<int>, unit_price: float, qty: int}
 * @phpstan-type CouponResult array{valid: bool, coupon?: Coupon, code: ?string, type: ?string, value: float|int, discount: float, free_shipping: bool, message: ?string}
 */
class CartPricing
{
    public function __construct(protected PromotionEngine $promotions) {}

    public function unitPrice(Product $product, ?ProductVariant $variant = null): float
    {
        return round((float) ($variant?->price_override ?? $product->currentPrice()), 2);
    }

    /**
     * Builds pricing lines from storefront items ({id, qty, color?, size?}); unknown or
     * inactive products are skipped. Color and size pick up a variant's special price.
     *
     * @param  array<int, array{id: int|string, qty?: int|string, color?: string|array{key?: string}|null, size?: string|null}>  $items
     * @return list<CartLine>
     */
    public function linesFromItems(array $items): array
    {
        $products = Product::query()
            ->where('status', 'active')
            ->whereKey(array_column($items, 'id'))
            ->with('categories:id')
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($items as $item) {
            $product = $products->get((int) $item['id']);

            if ($product === null) {
                continue;
            }

            $lines[] = $this->line($product, $this->unitPrice($product, $this->findVariant($product, $item)), max(1, (int) ($item['qty'] ?? 1)));
        }

        return $lines;
    }

    /**
     * @param  array{color?: string|array{key?: string}|null, size?: string|null}  $item
     */
    protected function findVariant(Product $product, array $item): ?ProductVariant
    {
        $colorKey = is_array($item['color'] ?? null) ? ($item['color']['key'] ?? null) : ($item['color'] ?? null);
        $size = $item['size'] ?? null;

        if (blank($colorKey) || blank($size)) {
            return null;
        }

        return ProductVariant::query()
            ->where('product_id', $product->id)
            ->whereHas('color', fn ($query) => $query->where('key', $colorKey))
            ->whereHas('size', fn ($query) => $query->where('label', $size))
            ->first();
    }

    /**
     * @return CartLine
     */
    public function line(Product $product, float $unitPrice, int $qty): array
    {
        return [
            'product_id' => $product->id,
            'category_ids' => $product->categories->modelKeys(),
            'unit_price' => $unitPrice,
            'qty' => $qty,
        ];
    }

    /**
     * Full price breakdown for a cart.
     *
     * @param  list<CartLine>  $lines
     * @return array{
     *     subtotal: float,
     *     promotion: ?Promotion,
     *     promotion_discount: float,
     *     coupon: ?CouponResult,
     *     coupon_discount: float,
     *     discount: float,
     *     free_shipping: bool,
     *     shipping: float,
     *     total: float
     * }
     */
    public function quote(array $lines, ?string $couponCode = null, ?ShippingCity $city = null, ?User $user = null, ?string $phone = null): array
    {
        $subtotal = round(array_sum(array_map(fn (array $line): float => $line['unit_price'] * $line['qty'], $lines)), 2);
        $promotion = $this->promotions->evaluate($lines, $subtotal);

        $coupon = filled($couponCode)
            ? $this->validateCoupon($couponCode, $subtotal, $lines, $user, $phone, $promotion['promotion'], $promotion['discount'])
            : null;

        $couponDiscount = $coupon !== null && $coupon['valid'] ? $coupon['discount'] : 0.0;
        $discount = round(min($subtotal, $promotion['discount'] + $couponDiscount), 2);
        $freeShipping = $promotion['free_shipping'] || ($coupon['free_shipping'] ?? false);
        $totalQty = max(1, (int) array_sum(array_column($lines, 'qty')));
        $shipping = $freeShipping ? 0.0 : $this->calculateShipping($city, max(0, $subtotal - $discount), $totalQty);

        return [
            'subtotal' => $subtotal,
            'promotion' => $promotion['promotion'] ?? $promotion['free_shipping_promotion'],
            'promotion_discount' => $promotion['discount'],
            'coupon' => $coupon,
            'coupon_discount' => $couponDiscount,
            'discount' => $discount,
            'free_shipping' => $freeShipping,
            'shipping' => $shipping,
            'total' => round(max(0, $subtotal - $discount) + $shipping, 2),
        ];
    }

    /**
     * Validates a coupon against the cart. Without `$lines` only coupons for the whole
     * cart can be checked; product- or category-scoped coupons need the cart items.
     *
     * @param  list<CartLine>|null  $lines
     * @return CouponResult
     */
    public function validateCoupon(
        ?string $code,
        float $subtotal,
        ?array $lines = null,
        ?User $user = null,
        ?string $phone = null,
        ?Promotion $promotion = null,
        float $promotionDiscount = 0.0,
    ): array {
        if (! $code || trim($code) === '') {
            return $this->rejected(null, 'يرجى إدخال كود الخصم');
        }

        $normalized = strtoupper(trim($code));
        $coupon = Coupon::query()->with(['products:id', 'categories:id'])->whereRaw('UPPER(code) = ?', [$normalized])->first();

        if (! $coupon || ! $coupon->is_active) {
            return $this->rejected($normalized, 'كود الخصم غير صالح');
        }

        $now = now();
        if (($coupon->starts_at && $coupon->starts_at->gt($now)) || ($coupon->ends_at && $coupon->ends_at->lt($now))) {
            return $this->rejected($coupon, 'انتهت صلاحية كود الخصم');
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return $this->rejected($coupon, 'تم استهلاك الحد الأقصى لكود الخصم');
        }

        if ($coupon->min_subtotal !== null && $subtotal < (float) $coupon->min_subtotal) {
            return $this->rejected($coupon, "الحد الأدنى للطلب لاستخدام الكود هو {$coupon->min_subtotal} ".StoreSettings::get()['currency']);
        }

        if ($promotion !== null && $promotionDiscount > 0 && ! $promotion->combinable_with_coupons) {
            return $this->rejected($coupon, 'لا يمكن استخدام كود الخصم مع العرض الحالي');
        }

        if ($coupon->first_order_only && $this->hasPreviousOrders($user, $phone)) {
            return $this->rejected($coupon, 'كود الخصم مخصص للطلب الأول فقط');
        }

        if ($coupon->per_customer_limit !== null && $this->customerUsageCount($coupon, $user, $phone) >= $coupon->per_customer_limit) {
            return $this->rejected($coupon, 'لقد استخدمت كود الخصم من قبل');
        }

        $eligibleTotal = $subtotal;

        if ($coupon->applies_to !== 'all') {
            if ($lines === null) {
                return $this->rejected($coupon, 'كود الخصم مخصص لمنتجات محددة، يرجى التحقق من السلة');
            }

            $eligibleTotal = PromotionEngine::filterLinesByScope(
                collect($lines),
                $coupon->applies_to,
                $coupon->products->modelKeys(),
                $coupon->categories->modelKeys(),
            )->sum(fn (array $line): float => $line['unit_price'] * $line['qty']);

            if ($eligibleTotal <= 0) {
                return $this->rejected($coupon, 'كود الخصم لا ينطبق على منتجات السلة');
            }
        }

        if ($subtotal > 0 && $promotionDiscount > 0) {
            $eligibleTotal *= max(0, 1 - $promotionDiscount / $subtotal);
        }

        $discount = match ($coupon->type) {
            'percent' => $eligibleTotal * ((float) $coupon->value / 100),
            'fixed' => min($eligibleTotal, (float) $coupon->value),
            default => 0.0,
        };

        if ($coupon->max_discount !== null && $coupon->max_discount > 0) {
            $discount = min($discount, (float) $coupon->max_discount);
        }

        return [
            'valid' => true,
            'coupon' => $coupon,
            'code' => $coupon->code,
            'type' => $coupon->type,
            'value' => (float) $coupon->value,
            'discount' => round(max(0, min($discount, $subtotal - $promotionDiscount)), 2),
            'free_shipping' => $coupon->type === 'free_shipping',
            'message' => null,
        ];
    }

    public function resolveCity(string|int|null $cityInput): ?ShippingCity
    {
        if (! $cityInput) {
            return null;
        }

        if (is_numeric($cityInput)) {
            return ShippingCity::query()->where('is_active', true)->find((int) $cityInput);
        }

        return ShippingCity::query()
            ->where('is_active', true)
            ->where('name_ar', trim((string) $cityInput))
            ->first();
    }

    public function calculateShipping(?ShippingCity $city, float $discountedSubtotal, int $totalQty = 1): float
    {
        $store = Setting::getValue('store', []);
        $defaultRate = (float) ($store['defaultShippingRate'] ?? 35);
        $defaultFreeOver = isset($store['freeShippingOver']) ? (float) $store['freeShippingOver'] : 500.0;

        $rate = $city ? (float) $city->rate : $defaultRate;
        $freeOver = $city && $city->free_over !== null ? (float) $city->free_over : $defaultFreeOver;

        if ($freeOver > 0 && $discountedSubtotal >= $freeOver) {
            return 0.0;
        }

        // GCC shipping: base covers <= 1 kg (approx. 1-2 abayas at ~0.5kg each); +25 AED/kg Land, +55 AED/kg Air.
        if ($city !== null && $city->country !== 'AE') {
            $weightKg = max(1, (int) ceil(max(1, $totalQty) * 0.5));
            $extraKg = max(0, $weightKg - 1);
            $perExtraKg = ($city->eta_days === '3-5' || str_contains($city->name_ar, 'جوي')) ? 55.0 : 25.0;

            return round($rate + ($extraKg * $perExtraKg), 2);
        }

        return round($rate, 2);
    }

    protected function hasPreviousOrders(?User $user, ?string $phone): bool
    {
        if ($user === null && blank($phone)) {
            return false;
        }

        return Order::query()
            ->whereNotIn('status', Order::NON_REVENUE_STATUSES)
            ->where(fn ($query) => $query
                ->when($user, fn ($query) => $query->orWhere('user_id', $user->id))
                ->when(filled($phone), fn ($query) => $query->orWhere('phone', $phone)))
            ->exists();
    }

    protected function customerUsageCount(Coupon $coupon, ?User $user, ?string $phone): int
    {
        if ($user === null && blank($phone)) {
            return 0;
        }

        return CouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where(fn ($query) => $query
                ->when($user, fn ($query) => $query->orWhere('user_id', $user->id))
                ->when(filled($phone), fn ($query) => $query->orWhere('phone', $phone)))
            ->count();
    }

    /**
     * @return CouponResult
     */
    protected function rejected(Coupon|string|null $coupon, string $message): array
    {
        $isCoupon = $coupon instanceof Coupon;

        return [
            'valid' => false,
            'code' => $isCoupon ? $coupon->code : $coupon,
            'type' => $isCoupon ? $coupon->type : null,
            'value' => $isCoupon ? (float) $coupon->value : 0,
            'discount' => 0.0,
            'free_shipping' => false,
            'message' => $message,
        ];
    }
}
