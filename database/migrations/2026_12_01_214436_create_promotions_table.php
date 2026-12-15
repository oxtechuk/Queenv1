<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->enum('type', ['percent', 'fixed', 'buy_x_get_y', 'free_shipping']);
            $table->decimal('value', 10, 2)->nullable();
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->decimal('min_subtotal', 10, 2)->nullable();
            $table->unsignedSmallInteger('buy_quantity')->nullable();
            $table->unsignedSmallInteger('get_quantity')->nullable();
            $table->enum('applies_to', ['all', 'products', 'categories'])->default('all');
            $table->string('badge_ar')->nullable();
            $table->string('badge_en')->nullable();
            $table->boolean('is_flash_sale')->default(false);
            $table->boolean('combinable_with_coupons')->default(true);
            $table->integer('priority')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
        });

        Schema::create('product_promotion', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('promotion_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'promotion_id']);
        });

        Schema::create('category_promotion', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('promotion_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'promotion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_promotion');
        Schema::dropIfExists('product_promotion');
        Schema::dropIfExists('promotions');
    }
};
