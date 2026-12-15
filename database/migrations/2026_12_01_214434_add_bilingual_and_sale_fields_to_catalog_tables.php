<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('description_en')->nullable()->after('description');
            $table->json('care_en')->nullable()->after('care');
            $table->decimal('sale_price', 10, 2)->nullable()->after('compare_at_price');
            $table->timestamp('sale_starts_at')->nullable()->after('sale_price');
            $table->timestamp('sale_ends_at')->nullable()->after('sale_starts_at');
            $table->string('meta_title_en')->nullable()->after('meta_title');
            $table->text('meta_description_en')->nullable()->after('meta_description');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->text('description_en')->nullable()->after('description');
        });

        Schema::table('colors', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name_ar');
        });

        Schema::table('fabrics', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name_ar');
        });

        Schema::table('shipping_cities', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name_ar');
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->string('title_ar')->nullable()->after('alt');
            $table->string('title_en')->nullable()->after('title_ar');
            $table->string('subtitle_ar')->nullable()->after('title_en');
            $table->string('subtitle_en')->nullable()->after('subtitle_ar');
            $table->string('cta_ar')->nullable()->after('subtitle_en');
            $table->string('cta_en')->nullable()->after('cta_ar');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->text('reply')->nullable()->after('body');
            $table->timestamp('replied_at')->nullable()->after('reply');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['reply', 'replied_at']);
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['title_ar', 'title_en', 'subtitle_ar', 'subtitle_en', 'cta_ar', 'cta_en']);
        });

        Schema::table('shipping_cities', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });

        Schema::table('fabrics', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });

        Schema::table('colors', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('description_en');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'description_en',
                'care_en',
                'sale_price',
                'sale_starts_at',
                'sale_ends_at',
                'meta_title_en',
                'meta_description_en',
            ]);
        });
    }
};
