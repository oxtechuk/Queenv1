<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * The store now sells in UAE dirhams. Only the untouched Saudi default is
 * switched, so a currency someone set on purpose is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->swap('ر.س', 'د.إ');
    }

    public function down(): void
    {
        $this->swap('د.إ', 'ر.س');
    }

    protected function swap(string $from, string $to): void
    {
        $setting = Setting::query()->find('store');

        if ($setting === null || ! is_array($setting->value) || ($setting->value['currency'] ?? null) !== $from) {
            return;
        }

        $setting->update(['value' => [...$setting->value, 'currency' => $to]]);
    }
};
