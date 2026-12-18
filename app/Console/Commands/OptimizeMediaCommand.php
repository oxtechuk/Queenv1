<?php

namespace App\Console\Commands;

use App\Services\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class OptimizeMediaCommand extends Command
{
    protected $signature = 'media:optimize {--force : Re-generate WebP variants even if up to date}';

    protected $description = 'Generate resized WebP variants for uploaded storefront images to reduce payload and LCP.';

    public function handle(): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('PHP GD extension does not have WebP support enabled.');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $files = Storage::disk('public')->allFiles();

        $converted = 0;
        $skipped = 0;
        $savedBytes = 0;

        foreach ($files as $file) {
            $result = ImageOptimizer::optimizePublicDiskPath($file, $force);
            if ($result['saved']) {
                $converted++;
                $savedBytes += max(0, $result['beforeBytes'] - $result['afterBytes']);
                $beforeKb = round($result['beforeBytes'] / 1024);
                $afterKb = round($result['afterBytes'] / 1024);
                $this->line("✓ {$file} ({$beforeKb} KB -> {$afterKb} KB)");
            } else {
                $skipped++;
            }
        }

        $savedMb = round($savedBytes / (1024 * 1024), 2);
        $this->info("Done. Optimized {$converted} image(s), skipped {$skipped}, saved {$savedMb} MB.");

        return self::SUCCESS;
    }
}
