<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Banner extends Model
{
    use LogsActivity;

    public $timestamps = false;

    protected $fillable = [
        'image',
        'image_mobile',
        'video',
        'alt',
        'title_ar',
        'title_en',
        'subtitle_ar',
        'subtitle_en',
        'cta_ar',
        'cta_en',
        'link',
        'sort_order',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * One of: live, scheduled, expired, off.
     */
    public function visibilityState(): string
    {
        $now = now();

        return match (true) {
            ! $this->is_active => 'off',
            $this->starts_at !== null && $this->starts_at->gt($now) => 'scheduled',
            $this->ends_at !== null && $this->ends_at->lt($now) => 'expired',
            default => 'live',
        };
    }

    public static function resolveUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return url(Storage::url($path));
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
