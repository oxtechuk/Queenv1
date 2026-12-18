<?php

use Database\Seeders\AbayaCollectionSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        // Adds S–XXL next to 52–60 and gives abayas and sets the missing sizes in their existing colors.
        // Existing variants, stock, prices, images and product details are never changed.
        AbayaCollectionSeeder::attachAbayaSizesToProducts();
    }
};
