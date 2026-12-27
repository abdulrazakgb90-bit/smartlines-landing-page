<?php

namespace App\Support;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns an uploaded image into WebP files in several widths and records it in the media table.
 *
 * Re-encoding drops EXIF/GPS data and anything hidden in the original file. The stored names
 * are random, never the visitor's file name. SVG is refused here: it needs a sanitiser first.
 */
class MediaStore
{
    /** Widths we generate (never larger than the original). */
    public const WIDTHS = [320, 640, 1024, 1600];

    public const QUALITY = 82;

    public const MAX_SIDE = 6000;

    public const MAX_PIXELS = 25_000_000;

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    private const DISK = 'public';

    public function store(UploadedFile $file, string $alt, ?User $by = null): Media
    {
        $realPath = $file->getRealPath();
        $info = $realPath ? @getimagesize($realPath) : false;

        if ($info === false || ! in_array($info[2], self::TYPES, true)) {
            throw new RuntimeException('unsupported');
        }

        [$width, $height] = $info;

        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE || $width * $height > self::MAX_PIXELS) {
            throw new RuntimeException('too_large_dimensions');
        }

        $restore = $this->raiseMemoryLimit();

        try {
            $source = @imagecreatefromstring((string) file_get_contents($realPath));

            if ($source === false) {
                throw new RuntimeException('unsupported');
            }

            $source = $this->orient($source, $info[2] === IMAGETYPE_JPEG ? $realPath : null);
            $variants = $this->writeVariants($source);
        } finally {
            $restore();
        }

        $largest = $variants[count($variants) - 1];

        return Media::create([
            'disk' => self::DISK,
            'path' => $largest['path'],
            'filename' => $this->cleanName($file->getClientOriginalName()),
            'mime_type' => 'image/webp',
            'size' => $largest['size'],
            'width' => $largest['width'],
            'height' => $largest['height'],
            'alt' => $alt,
            'variants' => $variants,
            'uploaded_by' => $by?->getKey(),
        ]);
    }

    /** Removes every file of the image (all sizes) and the row. */
    public function delete(Media $media): void
    {
        $disk = Storage::disk($media->disk);
        $paths = array_merge([$media->path], array_column($media->variants ?? [], 'path'));

        foreach (array_unique($paths) as $path) {
            $disk->delete($path);
        }

        $dir = dirname($media->path);

        if (str_starts_with($dir, 'media/') && $disk->allFiles($dir) === []) {
            $disk->deleteDirectory($dir);
        }

        $media->delete();
    }

    /**
     * @return array<int, array{width: int, height: int, path: string, size: int}> smallest first
     */
    private function writeVariants(\GdImage $source): array
    {
        $originalWidth = imagesx($source);
        $originalHeight = imagesy($source);
        $largest = min($originalWidth, max(self::WIDTHS));
        $widths = array_values(array_unique([
            ...array_filter(self::WIDTHS, fn (int $w) => $w < $largest),
            $largest,
        ]));

        $dir = 'media/'.now()->format('Y/m').'/'.Str::uuid();
        $disk = Storage::disk(self::DISK);
        $written = [];

        try {
            foreach ($widths as $w) {
                $w = max(1, $w);
                $h = max(1, (int) round($originalHeight * $w / $originalWidth));
                $image = $this->resize($source, $w, $h);

                ob_start();
                imagewebp($image, null, self::QUALITY);
                $data = (string) ob_get_clean();

                $path = "{$dir}/{$w}.webp";
                $disk->put($path, $data, 'public');
                $written[] = ['width' => $w, 'height' => $h, 'path' => $path, 'size' => strlen($data)];
            }
        } catch (\Throwable $e) {
            $disk->deleteDirectory($dir);

            throw $e;
        }

        return $written;
    }

    /** @param  positive-int  $width
     *  @param  positive-int  $height */
    private function resize(\GdImage $source, int $width, int $height): \GdImage
    {
        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, (int) imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $target;
    }

    /** Applies the camera's EXIF rotation so phone photos are not sideways. */
    private function orient(\GdImage $image, ?string $jpegPath): \GdImage
    {
        imagepalettetotruecolor($image);

        if ($jpegPath === null || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($jpegPath);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        $image = $rotated ?: $image;

        if (in_array($orientation, [2, 5], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif (in_array($orientation, [4, 7], true)) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        return $image;
    }

    private function cleanName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', basename($name)) ?? '';

        return mb_substr(trim($name) ?: 'image', 0, 150);
    }

    /** Decoding a big photo needs memory; raise the limit for this call only. */
    private function raiseMemoryLimit(): \Closure
    {
        $previous = ini_get('memory_limit');

        if ($previous !== '-1' && $this->bytes($previous) < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');

            return fn () => ini_set('memory_limit', (string) $previous);
        }

        return fn () => null;
    }

    private function bytes(string $value): int
    {
        $number = (int) $value;

        return match (strtolower(substr(trim($value), -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
