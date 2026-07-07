<?php

use App\Enums\LocationCategory;
use App\Models\Location;
use App\Services\LocationImageService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

test('locations reprocess images command upgrades stored cover images', function () {
    if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
        $this->markTestSkipped('GD/WebP not available.');
    }

    $source = imagecreatetruecolor(400, 300);
    $white = imagecolorallocate($source, 255, 255, 255);
    imagefilledrectangle($source, 0, 0, 400, 300, $white);

    $relativePath = 'locations/old-cover.jpg';
    $absolutePath = Storage::disk('public')->path($relativePath);
    @mkdir(dirname($absolutePath), 0777, true);
    imagejpeg($source, $absolutePath, 60);
    imagedestroy($source);

    $location = Location::create([
        'name' => 'Test Church',
        'category' => LocationCategory::Nature,
        'description' => 'Sample location',
        'latitude' => 13.45,
        'longitude' => 123.36,
        'image' => $relativePath,
    ]);

    Artisan::call('locations:reprocess-images');

    $location->refresh();

    expect($location->image)->not->toBe($relativePath)
        ->and($location->image)->toEndWith('.webp');

    Storage::disk('public')->assertMissing($relativePath);
    Storage::disk('public')->assertExists($location->image);
});

test('locations reprocess images command supports dry run', function () {
    $relativePath = 'locations/keep-me.jpg';
    Storage::disk('public')->put($relativePath, 'not-an-image');

    $location = Location::create([
        'name' => 'Dry Run Spot',
        'category' => LocationCategory::Nature,
        'description' => 'Sample location',
        'latitude' => 13.45,
        'longitude' => 123.36,
        'image' => $relativePath,
    ]);

    Artisan::call('locations:reprocess-images', ['--dry-run' => true]);

    $location->refresh();

    expect($location->image)->toBe($relativePath);
    Storage::disk('public')->assertExists($relativePath);
});
