<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->enum('type', ['percent', 'fixed', 'free_shipping'])->default('percent')->change();
            $table->string('description_ar')->nullable()->after('code');
            $table->string('description_en')->nullable()->after('description_ar');
            $table->decimal('max_discount', 10, 2)->nullable()->after('min_subtotal');
            $table->unsignedInteger('per_customer_limit')->nullable()->after('max_uses');
            $table->boolean('first_order_only')->default(false)->after('per_customer_limit');
            $table->enum('applies_to', ['all', 'products', 'categories'])->default('all')->after('first_order_only');
        });

        Schema::create('coupon_product', function (Blueprint $table) {
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['coupon_id', 'product_id']);
        });

        Schema::create('category_coupon', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'coupon_id']);
        });

        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 30)->nullable();
            $table->decimal('discount', 10, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['coupon_id', 'user_id']);
            $table->index(['coupon_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('category_coupon');
        Schema::dropIfExists('coupon_product');

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn([
                'description_ar',
                'description_en',
                'max_discount',
                'per_customer_limit',
                'first_order_only',
                'applies_to',
            ]);
        });
    }
};
