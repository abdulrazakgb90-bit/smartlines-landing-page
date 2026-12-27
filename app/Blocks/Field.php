<?php

namespace App\Blocks;

/**
 * Field schema builders. A block's schema is a list of these arrays; the visual
 * editor renders its side panel from them and the server turns them into
 * validation rules (see BlockRegistry::rules()).
 *
 * Types: text, textarea (plain text, tags are stripped on save), html (rich text,
 * allowlist-sanitised on save), boolean, select, image, link, icon, string_list,
 * list (repeatable group of fields) and group (a fixed nested object).
 *
 * @phpstan-type FieldSchema array{key: string, type: string, label: string, required?: bool, max?: int, options?: array<int, string>, fields?: array<int, array<string, mixed>>, min?: int}
 */
final class Field
{
    public static function text(string $key, string $label, bool $required = true, int $max = 200): array
    {
        return compact('key', 'label', 'required', 'max') + ['type' => 'text'];
    }

    public static function textarea(string $key, string $label, bool $required = true, int $max = 2000): array
    {
        return compact('key', 'label', 'required', 'max') + ['type' => 'textarea'];
    }

    /** Rich text. Only a small set of tags survives (see App\Support\HtmlSanitizer). */
    public static function html(string $key, string $label, bool $required = true, int $max = 20000): array
    {
        return compact('key', 'label', 'required', 'max') + ['type' => 'html'];
    }

    public static function boolean(string $key, string $label): array
    {
        return ['key' => $key, 'label' => $label, 'type' => 'boolean', 'required' => false];
    }

    /** @param  array<int, string>  $options */
    public static function select(string $key, string $label, array $options, bool $required = true): array
    {
        return compact('key', 'label', 'options', 'required') + ['type' => 'select'];
    }

    /** A media id; the server swaps it for {url, alt} before it reaches the page. */
    public static function image(string $key, string $label): array
    {
        return ['key' => $key, 'label' => $label, 'type' => 'image', 'required' => false];
    }

    /** An object with `label` and `href`. */
    public static function link(string $key, string $label, bool $required = true): array
    {
        return compact('key', 'label', 'required') + ['type' => 'link'];
    }

    /** SVG path data for a 24x24 stroke icon. */
    public static function icon(string $key, string $label): array
    {
        return ['key' => $key, 'label' => $label, 'type' => 'icon', 'required' => true, 'max' => 600];
    }

    public static function stringList(string $key, string $label, int $min = 1, int $max = 20, int $itemMax = 500): array
    {
        return ['key' => $key, 'label' => $label, 'type' => 'string_list', 'required' => $min > 0, 'min' => $min, 'max' => $max, 'item_max' => $itemMax];
    }

    /** @param  array<int, array<string, mixed>>  $fields */
    public static function list(string $key, string $label, array $fields, int $min = 0, int $max = 30): array
    {
        return ['key' => $key, 'label' => $label, 'type' => 'list', 'required' => $min > 0, 'min' => $min, 'max' => $max, 'fields' => $fields];
    }

    /** @param  array<int, array<string, mixed>>  $fields */
    public static function group(string $key, string $label, array $fields): array
    {
        return ['key' => $key, 'label' => $label, 'type' => 'group', 'required' => true, 'fields' => $fields];
    }
}
