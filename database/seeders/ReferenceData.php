<?php

namespace Database\Seeders;

use Illuminate\Support\Str;

/**
 * Content extracted from docs/reference/smartlines.html into
 * database/seeders/data/reference.json (Arabic text copied as rendered).
 * ReferenceCopyTest checks that every text in the seed data exists in the
 * reference page.
 */
class ReferenceData
{
    /** @var array<string, mixed>|null */
    private static ?array $data = null;

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return self::$data ??= json_decode(
            file_get_contents(database_path('seeders/data/reference.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key];
    }

    /**
     * Turn extracted blocks into stored blocks: stable shape, an id, visibility and options.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public static function blocks(array $blocks): array
    {
        return array_map(fn (array $block) => [
            'id' => (string) Str::uuid(),
            'type' => $block['type'],
            'visible' => true,
            'options' => ['background' => null, 'spacing' => null, 'floating' => true],
            'data' => $block['data'],
            ...array_intersect_key($block, ['placeholder' => 1, 'source' => 1]),
        ], $blocks);
    }
}
