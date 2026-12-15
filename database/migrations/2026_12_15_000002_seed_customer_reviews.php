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

        // Re-runs idempotently so live servers receive bundled photos, 7 abayas (replacing demo), and 8 reviews.
        app(AbayaCollectionSeeder::class)->run(app(ProductVariantGenerator::class));
    }
};
