<?php

namespace App\Services;

use App\Models\Color;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(protected CartPricing $pricing) {}

    public function create(array $payload, ?User $user = null): Order
    {
        return DB::transaction(function () use ($payload, $user) {
            $customer = $payload['customer'];
            $subtotal = 0.0;
            $orderItemsData = [];
            $lines = [];

            foreach ($payload['items'] as $index => $item) {
                $qty = (int) $item['qty'];
                $product = Product::query()
                    ->where('status', 'active')
                    ->with('categories:id')
                    ->find($item['id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id" => ['المنتج غير متاح حالياً.'],
                    ]);
                }

                $colorKey = is_array($item['color']) ? ($item['color']['key'] ?? null) : $item['color'];
                $sizeLabel = $item['size'];
                $isCustomSize = $sizeLabel === OrderItem::CUSTOM_SIZE;

                $color = Color::query()->where('key', $colorKey)->first();

                if ($isCustomSize) {
                    $soldInColor = $color && $product->variants()->where('color_id', $color->id)->exists();

                    if (! $soldInColor) {
                        throw ValidationException::withMessages([
                            "items.{$index}" => ["اللون غير صالح للمنتج {$product->name_ar}."],
                        ]);
                    }

                    // Made to order: there is no stock to check or reserve.
                    $variant = null;
                    $sizeLabel = OrderItem::CUSTOM_SIZE;
                } else {
                    $size = Size::query()->where('label', $sizeLabel)->first();

                    if (! $color || ! $size) {
                        throw ValidationException::withMessages([
                            "items.{$index}" => ["اللون أو المقاس غير صالح للمنتج {$product->name_ar}."],
                        ]);
                    }

                    /** @var ProductVariant|null $variant */
                    $variant = ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->where('color_id', $color->id)
                        ->where('size_id', $size->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $variant || $variant->stock < $qty) {
                        $available = $variant?->stock ?? 0;
                        throw ValidationException::withMessages([
                            "items.{$index}.qty" => ["المخزون غير كافٍ للمنتج {$product->name_ar} ({$color->name_ar} / {$size->label}). المتاح: {$available}"],
                        ]);
                    }

                    $variant->decrement('stock', $qty);
                    $sizeLabel = $size->label;
                }

                $unitPrice = $this->pricing->unitPrice($product, $variant);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal = round($subtotal + $lineTotal, 2);
                $lines[] = $this->pricing->line($product, $unitPrice, $qty);

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'name' => $product->name_ar,
                    'code' => $product->code,
                    'color_name' => $color->name_ar,
                    'size' => $sizeLabel,
                    'custom_details' => $isCustomSize ? trim((string) $item['customDetails']) : null,
                    'unit_price' => $unitPrice,
                    'qty' => $qty,
                    'line_total' => $lineTotal,
                ];
            }

            $city = $this->pricing->resolveCity($customer['cityId'] ?? $customer['city'] ?? null);
            $quote = $this->pricing->quote($lines, $payload['couponCode'] ?? null, $city, $user, $customer['phone']);

            $couponCode = null;
            if ($quote['coupon'] !== null) {
                if (! $quote['coupon']['valid']) {
                    throw ValidationException::withMessages([
                        'couponCode' => [$quote['coupon']['message'] ?? 'كود الخصم غير صالح.'],
                    ]);
                }

                /** @var Coupon $coupon */
                $coupon = Coupon::query()->whereKey($quote['coupon']['coupon']->id)->lockForUpdate()->first();
                if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
                    throw ValidationException::withMessages([
                        'couponCode' => ['تم استهلاك الحد الأقصى لكود الخصم.'],
                    ]);
                }
                $coupon->increment('used_count');
                $couponCode = $coupon->code;
            }

            $currency = StoreSettings::get()['currency'];

            $order = Order::create([
                'number' => $this->generateOrderNumber(),
                'user_id' => $user?->id,
                'customer_name' => $customer['name'],
                'phone' => $customer['phone'],
                'email' => $customer['email'] ?? null,
                'city_id' => $city?->id,
                'city_name' => $city?->name_ar ?? ($customer['city'] ?? null),
                'address' => $customer['address'],
                'notes' => $customer['notes'] ?? null,
                'payment_method' => $customer['payment'],
                'payment_status' => 'pending',
                'status' => 'pending',
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'shipping' => $quote['shipping'],
                'total' => $quote['total'],
                'currency' => $currency,
                'coupon_code' => $couponCode,
                'promotion_id' => $quote['promotion']?->id,
                'promotion_discount' => $quote['promotion_discount'],
                'coupon_discount' => $quote['coupon_discount'],
            ]);

            foreach ($orderItemsData as $itemRow) {
                OrderItem::create(array_merge($itemRow, ['order_id' => $order->id]));
            }

            if (isset($coupon)) {
                $order->couponUsage()->create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $user?->id,
                    'phone' => $customer['phone'],
                    'discount' => $quote['coupon_discount'],
                ]);
            }

            return $order->load('items');
        });
    }

    protected function generateOrderNumber(): string
    {
        do {
            $number = 'QS-'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        } while (Order::query()->where('number', $number)->exists());

        return Str::upper($number);
    }
}
