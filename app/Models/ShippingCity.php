<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ShippingCity extends Model
{
    use LogsActivity;

    public $timestamps = false;

    protected $fillable = [
        'name_ar',
        'name_en',
        'country',
        'rate',
        'free_over',
        'eta_days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'float',
            'free_over' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /**
     * All UAE emirates and delivery regions.
     *
     * @return list<array{name_ar: string, country: string, rate: float, free_over: float, eta_days: string}>
     */
    public static function uaeDefaults(): array
    {
        return [
            // Emirates
            ['name_ar' => 'دبي', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'أبوظبي', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'الشارقة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'عجمان', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'أم القيوين', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'رأس الخيمة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'الفجيرة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],

            // Abu Dhabi region
            ['name_ar' => 'العين', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-3'],
            ['name_ar' => 'مدينة خليفة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'مدينة محمد بن زايد', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'بني ياس', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'الشهامة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'مصفح', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'جزيرة الريم', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'جزيرة ياس', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'السمحة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'الظفرة (المنطقة الغربية)', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-4'],
            ['name_ar' => 'الرويس', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-4'],
            ['name_ar' => 'مدينة زايد', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-4'],
            ['name_ar' => 'غياثي', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-4'],
            ['name_ar' => 'ليوا', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-4'],
            ['name_ar' => 'المرفأ', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-4'],

            // Dubai region
            ['name_ar' => 'جبل علي', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '1-2'],
            ['name_ar' => 'حتا', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],

            // Sharjah region
            ['name_ar' => 'الذيد', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'خورفكان', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'كلباء', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'دبا الحصن', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'المدام', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'مليحة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],

            // Ajman region
            ['name_ar' => 'مصفوت', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'المنامة (عجمان)', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],

            // Umm Al Quwain region
            ['name_ar' => 'فلج المعلا', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],

            // Ras Al Khaimah region
            ['name_ar' => 'الرمس', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'شعم', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'الجزيرة الحمراء', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'دقداقة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],

            // Fujairah region
            ['name_ar' => 'دبا الفجيرة', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'مسافي', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'مربح', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
            ['name_ar' => 'قدفع', 'country' => 'AE', 'rate' => 20.0, 'free_over' => 0.0, 'eta_days' => '2-3'],
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('admin');
    }
}
