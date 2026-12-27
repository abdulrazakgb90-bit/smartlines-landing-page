<?php

namespace App\Support;

/**
 * URL slugs that keep Arabic letters (Str::slug would transliterate them into Latin gibberish).
 * Lower-cases Latin, turns anything that is not a letter or digit into one hyphen.
 */
final class Slug
{
    public static function make(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/[\p{Mn}\x{0640}]+/u', '', $text) ?? $text; // Arabic marks and tatweel
        $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text) ?? $text;

        return trim($text, '-');
    }
}
