<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizer
{
    private const RASTER_EXTS = ['jpg', 'jpeg', 'png'];

    /**
     * Resolve the best URL for a stored path, preferring an optimized .webp sibling if present.
     */
    public static function resolvePublicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        $webpPath = self::webpRelativePath($path);
        if ($webpPath !== null && Storage::disk('public')->exists($webpPath)) {
            return url(Storage::url($webpPath));
        }

        return url(Storage::url($path));
    }

    public static function webpRelativePath(string $path): ?string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($ext, self::RASTER_EXTS, true)) {
            return null;
        }

        return preg_replace('/\.[^.]+$/', '.webp', $path);
    }

    /**
     * Optimize a file on the public disk into a resized .webp sibling.
     *
     * @return array{saved: bool, beforeBytes: int, afterBytes: int, outputPath: string|null}
     */
    public static function optimizePublicDiskPath(string $relativePath, bool $force = false): array
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        $webpRel = self::webpRelativePath($relativePath);

        if ($webpRel === null || ! Storage::disk('public')->exists($relativePath)) {
            return ['saved' => false, 'beforeBytes' => 0, 'afterBytes' => 0, 'outputPath' => null];
        }

        $srcAbs = Storage::disk('public')->path($relativePath);
        $destAbs = Storage::disk('public')->path($webpRel);
        $beforeBytes = is_file($srcAbs) ? (int) filesize($srcAbs) : 0;

        if (! $force && is_file($destAbs) && filemtime($destAbs) >= (int) filemtime($srcAbs)) {
            return ['saved' => false, 'beforeBytes' => $beforeBytes, 'afterBytes' => (int) filesize($destAbs), 'outputPath' => $webpRel];
        }

        [$maxWidth, $quality] = self::profileForPath($relativePath);
        $ok = self::convertToWebp($srcAbs, $destAbs, $maxWidth, $quality);

        if (! $ok || ! is_file($destAbs)) {
            return ['saved' => false, 'beforeBytes' => $beforeBytes, 'afterBytes' => 0, 'outputPath' => null];
        }

        $afterBytes = (int) filesize($destAbs);
        if ($beforeBytes > 0 && $afterBytes >= $beforeBytes) {
            @unlink($destAbs);

            return ['saved' => false, 'beforeBytes' => $beforeBytes, 'afterBytes' => $beforeBytes, 'outputPath' => null];
        }

        return ['saved' => true, 'beforeBytes' => $beforeBytes, 'afterBytes' => $afterBytes, 'outputPath' => $webpRel];
    }

    /**
     * @return array{0: int, 1: int} [maxWidth, quality]
     */
    public static function profileForPath(string $path): array
    {
        $normalized = strtolower($path);

        return match (true) {
            str_contains($normalized, 'branding/') => [520, 86],
            str_contains($normalized, 'categories/') => [680, 80],
            str_contains($normalized, 'banners/') => [1440, 82],
            str_contains($normalized, 'reels/') => [720, 80],
            default => [900, 82],
        };
    }

    public static function convertToWebp(string $sourcePath, string $destPath, int $maxWidth = 900, int $quality = 82): bool
    {
        if (! function_exists('imagewebp') || ! is_file($sourcePath)) {
            return false;
        }

        $info = @getimagesize($sourcePath);
        if (! $info) {
            return false;
        }

        [$width, $height, $type] = $info;
        $img = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($sourcePath),
            default => null,
        };

        if (! $img) {
            return false;
        }

        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => @imagerotate($img, 180, 0),
                6 => @imagerotate($img, -90, 0),
                8 => @imagerotate($img, 90, 0),
                default => null,
            };
            if ($rotated) {
                imagedestroy($img);
                $img = $rotated;
                $width = imagesx($img);
                $height = imagesy($img);
            }
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($img);
        }
        imagealphablending($img, true);
        imagesavealpha($img, true);

        if ($width > $maxWidth && $maxWidth > 0) {
            $scaled = @imagescale($img, $maxWidth, -1, IMG_BICUBIC);
            if ($scaled) {
                if (function_exists('imagepalettetotruecolor')) {
                    @imagepalettetotruecolor($scaled);
                }
                imagealphablending($scaled, false);
                imagesavealpha($scaled, true);
                imagedestroy($img);
                $img = $scaled;
            }
        } else {
            imagealphablending($img, false);
            imagesavealpha($img, true);
        }

        $dir = dirname($destPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $written = @imagewebp($img, $destPath, $quality);
        imagedestroy($img);

        return (bool) $written;
    }
}
