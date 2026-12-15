<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'color_id',
        'path',
        'type',
        'alt',
        'sort_order',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleted(function (ProductImage $image): void {
            if ($image->isStoredLocally()) {
                Storage::disk('public')->delete($image->path);
            }
        });
    }

    /**
     * Uploaded files live on the public disk; absolute URLs and root paths are external assets.
     */
    public function isStoredLocally(): bool
    {
        return ! Str::startsWith($this->path, ['http://', 'https://', '/']);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function getUrlAttribute(): string
    {
        if (! $this->isStoredLocally()) {
            return $this->path;
        }

        return url(Storage::url($this->path));
    }
}
