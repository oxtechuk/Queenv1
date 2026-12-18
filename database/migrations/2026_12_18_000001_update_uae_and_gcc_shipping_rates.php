<?php

use App\Models\ShippingCity;
use App\Services\StoreSettings;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        // Updates UAE/GCC shipping regions and shipping settings ONLY (never overwrites products, prices, or images).
        foreach (ShippingCity::allDefaults() as $city) {
            ShippingCity::query()->updateOrCreate(
                ['name_ar' => $city['name_ar']],
                [...$city, 'is_active' => true]
            );
        }

        StoreSettings::save([
            'defaultShippingRate' => 35,
            'freeShippingOver' => 0,
            'announcements' => [
                'توصيل يومي داخل الإمارات بـ 35 د.إ (50 د.إ للمنطقة الغربية وبعيدة العين)',
                'شحن لدول الخليج من الباب للباب: بري 75 د.إ (5-7 أيام) · جوي 90 د.إ (3-5 أيام)',
                'خصم 10% على جميع العبايات بكود QUEEN10',
            ],
        ]);
    }
};
