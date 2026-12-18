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

        // Adds S–XXL next to the existing 52–60 sizes; products, variants and stock are untouched.
        AbayaCollectionSeeder::configureAbayaSizes();
    }
};
