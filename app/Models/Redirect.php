<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['from_path', 'to_path', 'status_code', 'is_active'])]
class Redirect extends Model
{
    private const CACHE_KEY = 'redirects.active';

    protected function casts(): array
    {
        return ['status_code' => 'integer', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        $flush = fn () => Cache::forget(self::CACHE_KEY);

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * Active rules keyed by the normalised source path (one cached query, flushed on any change).
     *
     * @return array<string, array{to: string, status: int}>
     */
    public static function lookup(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->where('is_active', true)->get()
            ->mapWithKeys(fn (Redirect $r) => [self::normalise($r->from_path) => ['to' => $r->to_path, 'status' => $r->status_code]])
            ->all());
    }

    /** Compare paths without a trailing slash, in decoded form, so `/a/` and `/%D8%A7` match their twins. */
    public static function normalise(string $path): string
    {
        $path = rawurldecode('/'.ltrim(trim($path), '/'));

        return $path === '/' ? '/' : rtrim($path, '/');
    }
}
