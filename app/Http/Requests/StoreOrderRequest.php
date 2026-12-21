<?php

namespace App\Http\Requests;

use App\Models\OrderItem;
use App\Services\StoreSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:150'],
            'customer.phone' => ['required', 'string', 'max:30'],
            'customer.email' => ['nullable', 'email', 'max:150'],
            'customer.city' => ['required_without:customer.cityId', 'string', 'max:100'],
            'customer.cityId' => ['nullable', 'integer', 'exists:shipping_cities,id'],
            'customer.address' => ['required', 'string', 'max:500'],
            'customer.payment' => ['required', Rule::in(StoreSettings::enabledPaymentMethods())],
            'customer.notes' => ['nullable', 'string', 'max:1000'],
            'couponCode' => ['nullable', 'string', 'max:50'],
            'express' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.size' => ['required', 'string', 'max:50'],
            'items.*.color' => ['required'],
            'items.*.customDetails' => ['nullable', 'required_if:items.*.size,'.OrderItem::CUSTOM_SIZE, 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer.payment.in' => __('admin.store_settings.payment_disabled', [], 'ar'),
            'items.*.id.exists' => 'أحد المنتجات في السلة لم يعد متاحاً، يرجى تحديث السلة وإعادة الإضافة.',
            'items.*.size.required' => 'يرجى اختيار مقاس صالح لكل منتج.',
            'items.*.customDetails.required_if' => 'يرجى كتابة المقاسات وتفاصيل الطلب المخصص.',
        ];
    }
}
