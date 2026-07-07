<?php

use App\Services\LocationImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

test('location image service upscales small uploads and stores webp', function () {
    if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
        $this->markTestSkipped('GD/WebP not available.');
    }

    $source = imagecreatetruecolor(320, 240);
    $white = imagecolorallocate($source, 255, 255, 255);
    imagefilledrectangle($source, 0, 0, 320, 240, $white);

    $temp = tempnam(sys_get_temp_dir(), 'loc-img');
    imagejpeg($source, $temp, 60);
    imagedestroy($source);

    $file = new UploadedFile($temp, 'small.jpg', 'image/jpeg', null, true);
    $service = app(LocationImageService::class);

    $path = $service->processAndStore($file, 'locations');

    expect($path)->toStartWith('locations/')
        ->and($path)->toEndWith('.webp');

    Storage::disk('public')->assertExists($path);

    $stored = Storage::disk('public')->path($path);
    $info = getimagesize($stored);

    expect($info)->not->toBeFalse()
        ->and(max($info[0], $info[1]))->toBeGreaterThanOrEqual(1280);

    @unlink($temp);
});
