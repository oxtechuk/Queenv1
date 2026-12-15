<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class VideoReel extends Model
{
    use LogsActivity;

    protected $fillable = [
        'product_id',
        'title_ar',
        'title_en',
        'video_url',
        'video_file',
        'poster_image',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Resolve uploaded file or external URL (YouTube / YouTube Shorts / Instagram / direct video).
     *
     * @return array{sourceType: string, videoUrl: ?string, embedUrl: ?string, videoId: ?string, defaultPoster: ?string}
     */
    public function resolvedSource(): array
    {
        if (filled($this->video_file)) {
            return [
                'sourceType' => 'file',
                'videoUrl' => Banner::resolveUrl($this->video_file),
                'embedUrl' => null,
                'videoId' => null,
                'defaultPoster' => null,
            ];
        }

        return static::parseVideoUrl((string) $this->video_url);
    }

    /**
     * @return array{sourceType: string, videoUrl: ?string, embedUrl: ?string, videoId: ?string, defaultPoster: ?string}
     */
    public static function parseVideoUrl(?string $url): array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return [
                'sourceType' => 'file',
                'videoUrl' => null,
                'embedUrl' => null,
                'videoId' => null,
                'defaultPoster' => null,
            ];
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i', $url, $m)) {
            $id = $m[1];

            return [
                'sourceType' => 'youtube',
                'videoUrl' => null,
                'embedUrl' => "https://www.youtube.com/embed/{$id}?autoplay=1&mute=1&loop=1&playlist={$id}&playsinline=1&rel=0&modestbranding=1&enablejsapi=1",
                'videoId' => $id,
                'defaultPoster' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg",
            ];
        }

        if (preg_match('~instagram\.com/(reel|reels|p|tv)/([A-Za-z0-9_-]+)~i', $url, $m)) {
            $kind = strtolower($m[1]) === 'reels' ? 'reel' : strtolower($m[1]);
            $code = $m[2];

            return [
                'sourceType' => 'instagram',
                'videoUrl' => null,
                'embedUrl' => "https://www.instagram.com/{$kind}/{$code}/embed/",
                'videoId' => $code,
                'defaultPoster' => null,
            ];
        }

        return [
            'sourceType' => 'file',
            'videoUrl' => Banner::resolveUrl($url),
            'embedUrl' => null,
            'videoId' => null,
            'defaultPoster' => null,
        ];
    }

    public function resolvedPosterUrl(): ?string
    {
        if (filled($this->poster_image)) {
            return Banner::resolveUrl($this->poster_image);
        }

        $source = $this->resolvedSource();
        if (filled($source['defaultPoster'])) {
            return $source['defaultPoster'];
        }

        return $this->product?->primaryImage?->url;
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
