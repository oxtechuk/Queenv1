<?php

use App\Services\ProductVariantGenerator;
use Database\Seeders\AbayaCollectionSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        app(AbayaCollectionSeeder::class)->run(app(ProductVariantGenerator::class));
    }
};
