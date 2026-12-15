<?php

namespace App\Services;

use App\Models\Promotion;
use Illuminate\Support\Collection;

/**
 * Picks the automatic promotion that applies to a cart.
 *
 * Only one discount promotion applies per order: the highest priority wins,
 * and the larger discount breaks ties. Free-shipping promotions are evaluated
 * separately and can apply alongside it.
 *
 * @phpstan-type CartLine array{product_id: int, category_ids: list<int>, unit_price: float, qty: int}
 */
class PromotionEngine
{
    /**
     * @param  list<CartLine>  $lines
     * @return array{promotion: ?Promotion, discount: float, free_shipping: bool, free_shipping_promotion: ?Promotion}
     */
    public function evaluate(array $lines, float $subtotal): array
    {
        $result = ['promotion' => null, 'discount' => 0.0, 'free_shipping' => false, 'free_shipping_promotion' => null];

        if ($lines === [] || $subtotal <= 0) {
            return $result;
        }

        $promotions = Promotion::query()
            ->running()
            ->with(['products:id', 'categories:id'])
            ->orderByDesc('priority')
            ->get();

        $candidates = [];

        foreach ($promotions as $promotion) {
            if ($promotion->min_subtotal !== null && $subtotal < $promotion->min_subtotal) {
                continue;
            }

            $eligible = $this->eligibleLines($promotion, $lines);

            if ($eligible->isEmpty()) {
                continue;
            }

            if ($promotion->type === 'free_shipping') {
                $result['free_shipping'] = true;
                $result['free_shipping_promotion'] ??= $promotion;

                continue;
            }

            $discount = round(min($this->discountFor($promotion, $eligible), $subtotal), 2);

            if ($discount > 0) {
                $candidates[] = ['promotion' => $promotion, 'discount' => $discount];
            }
        }

        usort($candidates, fn (array $a, array $b): int => [$b['promotion']->priority, $b['discount']] <=> [$a['promotion']->priority, $a['discount']]);

        if ($candidates !== []) {
            $result['promotion'] = $candidates[0]['promotion'];
            $result['discount'] = $candidates[0]['discount'];
        }

        return $result;
    }

    /**
     * @param  list<CartLine>  $lines
     * @return Collection<int, CartLine>
     */
    public function eligibleLines(Promotion $promotion, array $lines): Collection
    {
        return static::filterLinesByScope(
            collect($lines),
            $promotion->applies_to,
            $promotion->products->modelKeys(),
            $promotion->categories->modelKeys(),
        );
    }

    /**
     * Shared by promotions and coupons, which use the same all/products/categories scope.
     *
     * @param  Collection<int, CartLine>  $lines
     * @param  list<int>  $productIds
     * @param  list<int>  $categoryIds
     * @return Collection<int, CartLine>
     */
    public static function filterLinesByScope(Collection $lines, string $appliesTo, array $productIds, array $categoryIds): Collection
    {
        return match ($appliesTo) {
            'products' => $lines->filter(fn (array $line): bool => in_array($line['product_id'], $productIds, true))->values(),
            'categories' => $lines->filter(fn (array $line): bool => array_intersect($line['category_ids'], $categoryIds) !== [])->values(),
            default => $lines->values(),
        };
    }

    /**
     * @param  Collection<int, CartLine>  $eligible
     */
    protected function discountFor(Promotion $promotion, Collection $eligible): float
    {
        $eligibleTotal = $eligible->sum(fn (array $line): float => $line['unit_price'] * $line['qty']);

        $discount = match ($promotion->type) {
            'percent' => $eligibleTotal * ((float) $promotion->value / 100),
            'fixed' => min((float) $promotion->value, $eligibleTotal),
            'buy_x_get_y' => $this->buyXGetYDiscount($promotion, $eligible),
            default => 0.0,
        };

        if ($promotion->max_discount !== null && $promotion->max_discount > 0) {
            $discount = min($discount, (float) $promotion->max_discount);
        }

        return $discount;
    }

    /**
     * For every full group of (buy + get) eligible units, the cheapest `get` units are free.
     *
     * @param  Collection<int, CartLine>  $eligible
     */
    protected function buyXGetYDiscount(Promotion $promotion, Collection $eligible): float
    {
        $buy = max(1, (int) $promotion->buy_quantity);
        $get = max(1, (int) $promotion->get_quantity);

        $unitPrices = $eligible
            ->flatMap(fn (array $line): array => array_fill(0, $line['qty'], $line['unit_price']))
            ->sort()
            ->values();

        $freeUnits = intdiv($unitPrices->count(), $buy + $get) * $get;

        return (float) $unitPrices->take($freeUnits)->sum();
    }
}
