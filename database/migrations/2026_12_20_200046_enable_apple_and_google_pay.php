<?php

use App\Models\Setting;
use App\Services\StoreSettings;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Turns on Apple Pay and Google Pay (both through Stripe) next to the methods already enabled.
        $stored = Setting::getValue(StoreSettings::KEY, []);
        $enabled = is_array($stored) ? ($stored['paymentMethods'] ?? null) : null;

        if (! is_array($enabled)) {
            return;
        }

        StoreSettings::save([
            'paymentMethods' => array_values(array_intersect(
                StoreSettings::PAYMENT_METHODS,
                array_unique([...$enabled, 'apple', 'google']),
            )),
        ]);
    }
};
