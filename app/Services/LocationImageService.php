<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Normalizes admin location uploads for crisp display in the mobile app.
 *
 * Small or heavily compressed images are upscaled to a minimum long side,
 * large images are downscaled, lightly sharpened, and saved as high-quality WebP.
 */
class LocationImageService
{
    private const MIN_LONG_SIDE = 1280;

    private const MAX_LONG_SIDE = 1920;

    private const WEBP_QUALITY = 88;

    public function processAndStore(UploadedFile $file, string $directory): string
    {
        if (! extension_loaded('gd')) {
            return $file->store($directory, 'public');
        }

        $path = $file->getRealPath();
        if (! is_string($path)) {
            return $file->store($directory, 'public');
        }

        $newPath = $this->processAbsolutePath($path, $directory, applyExif: true);
        if ($newPath === null) {
            return $file->store($directory, 'public');
        }

        return $newPath;
    }

    /**
     * Reprocess an image already on the public disk. Returns the stored path,
     * or null when the file is missing or not a supported image.
     */
    public function reprocessStoredPath(
        string $relativePath,
        string $directory,
        bool $force = false,
    ): ?string {
        $disk = Storage::disk('public');

        if (! $disk->exists($relativePath)) {
            return null;
        }

        if (! extension_loaded('gd')) {
            return $relativePath;
        }

        if (! $force && $this->isAlreadyOptimized($disk->path($relativePath), $relativePath)) {
            return $relativePath;
        }

        $newPath = $this->processAbsolutePath(
            $disk->path($relativePath),
            $directory,
            applyExif: str_ends_with(strtolower($relativePath), '.jpg')
                || str_ends_with(strtolower($relativePath), '.jpeg'),
        );

        if ($newPath === null) {
            return null;
        }

        if ($newPath !== $relativePath) {
            $disk->delete($relativePath);
        }

        return $newPath;
    }

    private function isAlreadyOptimized(string $absolutePath, string $relativePath): bool
    {
        if (! str_ends_with(strtolower($relativePath), '.webp')) {
            return false;
        }

        $info = @getimagesize($absolutePath);
        if ($info === false) {
            return false;
        }

        $longSide = max($info[0], $info[1]);

        return $longSide >= self::MIN_LONG_SIDE && $longSide <= self::MAX_LONG_SIDE;
    }

    private function processAbsolutePath(
        string $absolutePath,
        string $directory,
        bool $applyExif = false,
    ): ?string {
        $source = $this->loadImageFromPath($absolutePath);
        if ($source === null) {
            return null;
        }

        if ($applyExif) {
            $source = $this->applyExifOrientationFromPath($source, $absolutePath);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        [$targetWidth, $targetHeight] = $this->targetDimensions($width, $height);

        $canvas = $this->resizeCanvas($source, $width, $height, $targetWidth, $targetHeight);
        imagedestroy($source);

        $this->sharpen($canvas);
        $binary = $this->encodeWebp($canvas);
        imagedestroy($canvas);

        if ($binary === null) {
            return null;
        }

        $filename = Str::uuid()->toString().'.webp';
        $path = trim($directory, '/').'/'.$filename;

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function targetDimensions(int $width, int $height): array
    {
        $longSide = max($width, $height);
        $scale = 1.0;

        if ($longSide < self::MIN_LONG_SIDE) {
            $scale = self::MIN_LONG_SIDE / $longSide;
        } elseif ($longSide > self::MAX_LONG_SIDE) {
            $scale = self::MAX_LONG_SIDE / $longSide;
        }

        return [
            max(1, (int) round($width * $scale)),
            max(1, (int) round($height * $scale)),
        ];
    }

    private function loadImageFromPath(string $path): ?\GdImage
    {
        $mime = @mime_content_type($path) ?: '';

        return match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($path) ?: null,
            'image/png' => @imagecreatefrompng($path) ?: null,
            'image/gif' => @imagecreatefromgif($path) ?: null,
            'image/webp' => @imagecreatefromwebp($path) ?: null,
            default => null,
        };
    }

    private function applyExifOrientationFromPath(\GdImage $source, string $path): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array(@mime_content_type($path), ['image/jpeg', 'image/jpg'], true)) {
            return $source;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        return match ($orientation) {
            2 => $this->flipHorizontal($source),
            3 => imagerotate($source, 180, 0) ?: $source,
            4 => $this->flipVertical($source),
            5 => $this->flipHorizontal(imagerotate($source, -90, 0) ?: $source),
            6 => imagerotate($source, -90, 0) ?: $source,
            7 => $this->flipHorizontal(imagerotate($source, 90, 0) ?: $source),
            8 => imagerotate($source, 90, 0) ?: $source,
            default => $source,
        };
    }

    private function flipHorizontal(\GdImage $source): \GdImage
    {
        imageflip($source, IMG_FLIP_HORIZONTAL);

        return $source;
    }

    private function flipVertical(\GdImage $source): \GdImage
    {
        imageflip($source, IMG_FLIP_VERTICAL);

        return $source;
    }

    private function resizeCanvas(
        \GdImage $source,
        int $sourceWidth,
        int $sourceHeight,
        int $targetWidth,
        int $targetHeight,
    ): \GdImage {
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, true);
        imagesavealpha($canvas, false);

        $background = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $background);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $sourceWidth,
            $sourceHeight,
        );

        return $canvas;
    }

    private function sharpen(\GdImage $canvas): void
    {
        if (! function_exists('imageconvolution')) {
            return;
        }

        $matrix = [
            [-1, -1, -1],
            [-1, 16, -1],
            [-1, -1, -1],
        ];

        @imageconvolution($canvas, $matrix, 8, 0);
    }

    private function encodeWebp(\GdImage $canvas): ?string
    {
        if (! function_exists('imagewebp')) {
            return null;
        }

        ob_start();
        $saved = imagewebp($canvas, null, self::WEBP_QUALITY);
        $binary = ob_get_clean();

        if ($saved !== true || ! is_string($binary) || $binary === '') {
            return null;
        }

        return $binary;
    }
}
