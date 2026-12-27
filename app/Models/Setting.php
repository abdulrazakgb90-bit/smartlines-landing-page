<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value site settings, grouped (general, navigation, contact, social,
 * footer, ui, identity, seo). The whole table is cached and flushed on write.
 */
#[Fillable(['group', 'key', 'value'])]
class Setting extends Model
{
    private const CACHE_KEY = 'settings.all';

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    protected static function booted(): void
    {
        $flush = fn () => Cache::forget(self::CACHE_KEY);

        static::saved($flush);
        static::deleted($flush);
    }

    /** @return array<string, array<string, mixed>> */
    public static function cached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $all = [];

            foreach (static::query()->get(['group', 'key', 'value']) as $row) {
                $all[$row->group][$row->key] = $row->value;
            }

            return $all;
        });
    }

    public static function get(string $group, string $key, mixed $default = null): mixed
    {
        return static::cached()[$group][$key] ?? $default;
    }

    public static function put(string $group, string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['group' => $group, 'key' => $key], ['value' => $value]);
    }
}
