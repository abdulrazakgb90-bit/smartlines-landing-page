<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The site icon: the browser tab icon, the phone home-screen icon and the logo in the admin panel.
 *
 * An admin uploads one picture. It is cropped to a centred square and re-encoded as PNG files
 * (GD, so metadata and anything hidden in the original are dropped). Until someone uploads one,
 * the SmartLines icons in public/icons are used. SVG is not accepted (it needs a sanitiser first).
 */
class SiteIcon
{
    /** 32: browser tab, 180: iOS home screen, 192 and 512: Android and search results. */
    public const SIZES = [32, 180, 192, 512];

    public const MIN_SIDE = 128;

    public const MAX_SIDE = 4000;

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    private const DISK = 'public';

    /** @return array<int, string> size => URL, always complete (custom icon or the default one) */
    public static function urls(): array
    {
        $dir = self::directory();

        return collect(self::SIZES)->mapWithKeys(fn (int $size) => [
            $size => $dir ? Storage::disk(self::DISK)->url("{$dir}/{$size}.png") : "/icons/default-{$size}.png",
        ])->all();
    }

    public static function url(int $size = 192): string
    {
        return self::urls()[$size];
    }

    public static function isCustom(): bool
    {
        return self::directory() !== null;
    }

    /** @throws RuntimeException `unsupported` or `too_large_dimensions` or `too_small` */
    public function store(UploadedFile $file): void
    {
        $path = $file->getRealPath();
        $info = $path ? @getimagesize($path) : false;

        if ($info === false || ! in_array($info[2], self::TYPES, true)) {
            throw new RuntimeException('unsupported');
        }

        [$width, $height] = $info;

        if ($width < self::MIN_SIDE || $height < self::MIN_SIDE) {
            throw new RuntimeException('too_small');
        }

        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            throw new RuntimeException('too_large_dimensions');
        }

        $source = @imagecreatefromstring((string) file_get_contents($path));

        if ($source === false) {
            throw new RuntimeException('unsupported');
        }

        $side = min($width, $height);
        $dir = 'identity/icon/'.Str::uuid();
        $disk = Storage::disk(self::DISK);

        try {
            foreach (self::SIZES as $size) {
                $target = imagecreatetruecolor($size, $size);
                imagealphablending($target, false);
                imagesavealpha($target, true);
                imagefill($target, 0, 0, (int) imagecolorallocatealpha($target, 0, 0, 0, 127));
                imagecopyresampled($target, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);

                ob_start();
                imagepng($target, null, 9);
                $disk->put("{$dir}/{$size}.png", (string) ob_get_clean(), 'public');
            }
        } catch (\Throwable $e) {
            $disk->deleteDirectory($dir);

            throw $e;
        }

        $this->remove();
        Setting::put('identity', 'site_icon', ['dir' => $dir]);
    }

    /** Back to the default SmartLines icon. */
    public function remove(): void
    {
        $dir = self::directory();

        if ($dir !== null) {
            Storage::disk(self::DISK)->deleteDirectory($dir);
        }

        Setting::query()->where('group', 'identity')->where('key', 'site_icon')->get()->each->delete();
    }

    /** Only ever a folder this class made, whatever the settings table holds. */
    private static function directory(): ?string
    {
        $dir = Setting::get('identity', 'site_icon')['dir'] ?? null;

        return is_string($dir) && preg_match('~^identity/icon/[0-9a-f-]{36}$~', $dir) ? $dir : null;
    }
}
