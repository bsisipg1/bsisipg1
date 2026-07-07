<?php

namespace App\Console\Commands;

use App\Enums\LocationGalleryType;
use App\Models\Location;
use App\Models\LocationGallery;
use App\Services\LocationImageService;
use Illuminate\Console\Command;

class ReprocessLocationImages extends Command
{
    protected $signature = 'locations:reprocess-images
                            {--force : Reprocess even if the file is already optimized WebP}
                            {--dry-run : Show what would change without updating files}';

    protected $description = 'Enhance existing location cover and gallery images for the mobile app';

    public function handle(LocationImageService $images): int
    {
        if (! extension_loaded('gd')) {
            $this->error('The PHP GD extension is required to reprocess images.');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Dry run — no files or database records will be changed.');
        }

        $stats = [
            'covers_processed' => 0,
            'covers_skipped' => 0,
            'covers_failed' => 0,
            'gallery_processed' => 0,
            'gallery_skipped' => 0,
            'gallery_failed' => 0,
        ];

        Location::query()
            ->orderBy('id')
            ->cursor()
            ->each(function (Location $location) use ($images, $force, $dryRun, &$stats) {
                $this->reprocessCover($location, $images, $force, $dryRun, $stats);
            });

        LocationGallery::query()
            ->where('type', LocationGalleryType::Image)
            ->orderBy('id')
            ->cursor()
            ->each(function (LocationGallery $item) use ($images, $force, $dryRun, &$stats) {
                $this->reprocessGalleryItem($item, $images, $force, $dryRun, $stats);
            });

        $this->newLine();
        $this->info('Location image reprocess complete.');
        $this->table(
            ['Type', 'Processed', 'Skipped', 'Failed'],
            [
                ['Cover images', $stats['covers_processed'], $stats['covers_skipped'], $stats['covers_failed']],
                ['Gallery images', $stats['gallery_processed'], $stats['gallery_skipped'], $stats['gallery_failed']],
            ],
        );

        return self::SUCCESS;
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function reprocessCover(
        Location $location,
        LocationImageService $images,
        bool $force,
        bool $dryRun,
        array &$stats,
    ): void {
        $currentPath = $location->image;
        if ($currentPath === null || $currentPath === '') {
            $stats['covers_skipped']++;

            return;
        }

        if ($dryRun) {
            $this->line("Cover #{$location->id} ({$location->name}): would reprocess {$currentPath}");
            $stats['covers_processed']++;

            return;
        }

        $newPath = $images->reprocessStoredPath($currentPath, 'locations', $force);

        if ($newPath === null) {
            $this->warn("Cover #{$location->id}: failed or unsupported — {$currentPath}");
            $stats['covers_failed']++;

            return;
        }

        if ($newPath === $currentPath) {
            $stats['covers_skipped']++;

            return;
        }

        $location->update(['image' => $newPath]);
        $this->line("Cover #{$location->id}: {$currentPath} → {$newPath}");
        $stats['covers_processed']++;
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function reprocessGalleryItem(
        LocationGallery $item,
        LocationImageService $images,
        bool $force,
        bool $dryRun,
        array &$stats,
    ): void {
        $currentPath = $item->path;
        if ($currentPath === null || $currentPath === '') {
            $stats['gallery_skipped']++;

            return;
        }

        if ($dryRun) {
            $this->line("Gallery #{$item->id}: would reprocess {$currentPath}");
            $stats['gallery_processed']++;

            return;
        }

        $newPath = $images->reprocessStoredPath($currentPath, 'locations/gallery', $force);

        if ($newPath === null) {
            $this->warn("Gallery #{$item->id}: failed or unsupported — {$currentPath}");
            $stats['gallery_failed']++;

            return;
        }

        if ($newPath === $currentPath) {
            $stats['gallery_skipped']++;

            return;
        }

        $item->update(['path' => $newPath]);
        $this->line("Gallery #{$item->id}: {$currentPath} → {$newPath}");
        $stats['gallery_processed']++;
    }
}
