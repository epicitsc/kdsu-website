<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Server-side image hardening for every upload:
 *  - checks the REAL content type (finfo + getimagesize), not the extension;
 *  - re-encodes the pixels with GD, which drops any embedded payload, EXIF and GPS data;
 *  - resizes to at most 1600px wide (keeps pages fast);
 *  - stores under a random filename with a safe image extension only.
 */
class ImageSanitizer
{
    public const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public const MAX_WIDTH = 1600;

    public static function store(UploadedFile $file, string $directory = 'media'): string
    {
        $path = $file->getRealPath();
        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'The upload could not be read.']);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $info = @getimagesize($path);

        if (! in_array($mime, self::ALLOWED_MIME, true) || $info === false || ! in_array($info['mime'], self::ALLOWED_MIME, true)) {
            throw ValidationException::withMessages(['file' => 'Only JPG, PNG, WebP or GIF images are allowed.']);
        }

        $image = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            'image/gif' => @imagecreatefromgif($path),
        };

        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages(['file' => 'This image file appears to be damaged.']);
        }

        $image = self::orient($image, $path, $info['mime']);
        $image = self::resize($image);

        // PNG/GIF keep transparency (logos); photos become optimised JPEG; WebP stays WebP.
        $extension = match ($info['mime']) {
            'image/png', 'image/gif' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        ob_start();
        match ($extension) {
            'png' => imagepng($image, null, 7),
            'webp' => imagewebp($image, null, 82),
            default => imagejpeg($image, null, 82),
        };
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        $target = trim($directory, '/').'/'.Str::random(40).'.'.$extension;
        Storage::disk('public')->put($target, $binary);

        return $target;
    }

    private static function resize(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= self::MAX_WIDTH) {
            // Still copy onto a fresh canvas so nothing but pixels survives.
            $canvas = self::canvas($width, $height);
            imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);
            imagedestroy($image);

            return $canvas;
        }

        $newHeight = (int) round($height * self::MAX_WIDTH / $width);
        $canvas = self::canvas(self::MAX_WIDTH, $newHeight);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, self::MAX_WIDTH, $newHeight, $width, $height);
        imagedestroy($image);

        return $canvas;
    }

    private static function canvas(int $width, int $height): GdImage
    {
        $canvas = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, (int) imagecolorallocatealpha($canvas, 0, 0, 0, 127));

        return $canvas;
    }

    /** Apply the camera's EXIF rotation before EXIF is discarded (phone photos). */
    private static function orient(GdImage $image, string $path, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $rotation = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($rotation === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $rotation, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
