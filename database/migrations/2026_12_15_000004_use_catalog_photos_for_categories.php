<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Product seeding removed so production prices and images edited in admin are never overwritten.
    }
};
