<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->number,
            'number' => $this->number,
            'status' => $this->status,
            'paymentStatus' => $this->payment_status,
            'paymentMethod' => $this->payment_method,
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'shipping' => (float) $this->shipping,
            'total' => (float) $this->total,
            'currency' => $this->currency,
            'couponCode' => $this->coupon_code,
            'trackingNumber' => $this->tracking_number,
            'createdAt' => $this->created_at?->toIso8601String(),
            'customer' => [
                'name' => $this->customer_name,
                'phone' => $this->phone,
                'email' => $this->email,
                'city' => $this->city_name ?? $this->city?->name_ar,
                'address' => $this->address,
                'notes' => $this->notes,
            ],
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'productId' => $item->product_id,
                'name' => $item->name,
                'code' => $item->code,
                'color' => $item->color_name,
                'size' => $item->size,
                'customDetails' => $item->custom_details,
                'unitPrice' => (float) $item->unit_price,
                'qty' => (int) $item->qty,
                'lineTotal' => (float) $item->line_total,
            ])->values()),
        ];
    }
}
