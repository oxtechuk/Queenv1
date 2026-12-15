<?php

use App\Models\ShippingCity;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        ShippingCity::withoutEvents(function (): void {
            ShippingCity::query()
                ->where('country', '!=', 'AE')
                ->update(['is_active' => false]);

            foreach (ShippingCity::uaeDefaults() as $city) {
                ShippingCity::query()->updateOrCreate(
                    ['name_ar' => $city['name_ar']],
                    [...$city, 'is_active' => true],
                );
            }
        });
    }

    public function down(): void
    {
        ShippingCity::withoutEvents(function (): void {
            $names = array_column(ShippingCity::uaeDefaults(), 'name_ar');

            ShippingCity::query()
                ->whereIn('name_ar', $names)
                ->update(['is_active' => false]);
        });
    }
};
