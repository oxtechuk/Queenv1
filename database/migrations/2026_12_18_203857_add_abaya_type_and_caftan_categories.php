<?php

use App\Models\Category;
use App\Services\StorefrontBootstrap;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Category tabs to add. Existing categories only get their names refreshed;
     * images and products are never touched, so admin edits stay intact.
     *
     * @var array<string, array{name_ar: string, name_en: string, color_key: string, description: string, description_en: string}>
     */
    private const CATEGORIES = [
        'daily' => [
            'name_ar' => 'عبايات يومية',
            'name_en' => 'Daily Abayas',
            'color_key' => 'navy',
            'description' => 'عملية ومريحة للدوام والطلعات اليومية.',
            'description_en' => 'Practical, comfortable abayas for work and everyday outings.',
        ],
        'formal' => [
            'name_ar' => 'عبايات رسمية',
            'name_en' => 'Formal Abayas',
            'color_key' => 'black',
            'description' => 'قصّات راقية وأنيقة للعمل والمقابلات والزيارات الرسمية.',
            'description_en' => 'Refined, elegant cuts for work, meetings and formal visits.',
        ],
        'occasions' => [
            'name_ar' => 'عبايات مناسبات',
            'name_en' => 'Occasion Abayas',
            'color_key' => 'plum',
            'description' => 'للأعراس والأعياد والمناسبات الخاصة.',
            'description_en' => 'For weddings, Eid and special occasions.',
        ],
        'moroccan-caftans' => [
            'name_ar' => 'قفاطين مغربية',
            'name_en' => 'Moroccan Caftans',
            'color_key' => 'maroon',
            'description' => 'قفاطين مغربية أصيلة بتطريز وتفاصيل فاخرة.',
            'description_en' => 'Authentic Moroccan caftans with rich embroidery and detailing.',
        ],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::CATEGORIES as $slug => $data) {
                $category = Category::query()->where('slug', $slug)->first();

                if ($category !== null) {
                    $category->update([
                        'name_ar' => $data['name_ar'],
                        'name_en' => $data['name_en'],
                        'show_in_menu' => true,
                        'is_active' => true,
                    ]);

                    continue;
                }

                Category::query()->create([
                    ...$data,
                    'slug' => $slug,
                    'sort_order' => (int) Category::query()->max('sort_order') + 1,
                    'show_in_menu' => true,
                    'is_active' => true,
                ]);
            }
        });

        StorefrontBootstrap::forget();
    }

    public function down(): void
    {
        Category::query()
            ->whereIn('slug', ['formal', 'moroccan-caftans'])
            ->whereDoesntHave('products')
            ->delete();

        StorefrontBootstrap::forget();
    }
};
