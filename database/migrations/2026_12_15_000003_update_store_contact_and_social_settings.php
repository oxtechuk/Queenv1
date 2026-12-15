<?php

use App\Services\StoreSettings;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        StoreSettings::save([
            'whatsapp' => '971506130103',
            'phone' => '+971 50 613 0103',
            'social' => array_replace(StoreSettings::get()['social'] ?? [], [
                'instagram' => 'https://www.instagram.com/queen99991114',
            ]),
        ]);
    }
};
