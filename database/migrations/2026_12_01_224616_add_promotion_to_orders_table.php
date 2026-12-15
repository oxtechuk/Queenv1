<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promotion_id')->nullable()->after('coupon_code')->constrained()->nullOnDelete();
            $table->decimal('promotion_discount', 10, 2)->default(0)->after('promotion_id');
            $table->decimal('coupon_discount', 10, 2)->default(0)->after('promotion_discount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promotion_id');
            $table->dropColumn(['promotion_discount', 'coupon_discount']);
        });
    }
};
