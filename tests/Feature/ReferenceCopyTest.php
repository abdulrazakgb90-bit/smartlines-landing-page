<?php

use App\Models\Client;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Work;
use Database\Seeders\DatabaseSeeder;

/**
 * "Copy the Arabic text exactly and do not invent content": every text stored by the
 * seeders must exist in docs/reference/smartlines.html (or, for the one block marked
 * source=prd, in docs/PRD.md).
 */
function pageText(string $path): string
{
    $html = file_get_contents($path);

    // Labels and titles live in attributes, not in the visible text.
    preg_match_all('/(?:aria-label|title)="([^"]*)"/u', $html, $attributes);
    $attributeText = ' '.implode(' ', $attributes[1]);
    $text = html_entity_decode(strip_tags(preg_replace('~<style\b.*?</style>~s', '', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return preg_replace('/\s+/u', ' ', $text.$attributeText);
}

/** @return array<int, string> */
function textLeaves(mixed $value, string $key = ''): array
{
    $skipKeys = ['id', 'type', 'art', 'icon', 'href', 'about', 'key', 'glow', 'slug', 'options_from', 'visible', 'placeholder', 'source', 'show_hint', 'show_draft_note', 'required', 'full', 'background', 'spacing', 'floating'];

    if (is_array($value)) {
        $out = [];

        foreach ($value as $k => $v) {
            $out = [...$out, ...textLeaves($v, is_string($k) ? $k : $key)];
        }

        return $out;
    }

    if (! is_string($value) || in_array($key, $skipKeys, true) || preg_match('/^[a-z0-9_\-\/#]+$/i', $value)) {
        return [];
    }

    return [$value];
}

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('stores only text that exists in the reference page', function () {
    $reference = pageText(base_path('docs/reference/smartlines.html'));
    $prd = pageText(base_path('docs/PRD.md'));
    $missing = [];

    // Strings with no counterpart in the reference, written for features it did not have.
    $added = [
        'تم استلام طلبك بنجاح، وسنتواصل معك في أقرب وقت.',
        'تعذر إرسال طلبك. تحقق من الحقول المعلّمة وحاول مرة أخرى.',
    ];

    $check = function (string $where, array $strings, string $haystack) use (&$missing) {
        foreach ($strings as $s) {
            if (! str_contains($haystack, trim($s))) {
                $missing[] = "$where: $s";
            }
        }
    };

    foreach (Page::all() as $page) {
        $check("page {$page->slug} title", [$page->title], $reference);

        foreach ($page->published_blocks as $block) {
            $data = $block['data'];

            // Copy written for this site because the reference has none (contact form messages): listed in $added.
            // The home clients block is sourced from the PRD, but its "see our work" link is in the reference.
            $extra = [...textLeaves(['x' => $data['success_message'] ?? null]), ...textLeaves(['x' => $data['error_message'] ?? null])];
            $link = textLeaves($data['more_link'] ?? []);
            unset($data['success_message'], $data['error_message'], $data['more_link']);

            expect(array_diff($extra, $added))->toBe([]);
            $check("page {$page->slug}/{$block['type']}", textLeaves($data), ($block['source'] ?? null) === 'prd' ? $prd : $reference);
            $check("page {$page->slug}/{$block['type']} link", $link, $reference);
        }

        $check("seo {$page->slug}", [$page->seo->title], $reference);
    }

    foreach (Product::all() as $p) {
        $check("product {$p->slug}", [$p->name, $p->name_latin, $p->card_summary, $p->list_summary, $p->seo->title, ...textLeaves($p->published_blocks)], $reference);
    }

    foreach (Service::all() as $s) {
        $check("service {$s->slug}", [$s->name, $s->summary, ...$s->bullets], $reference);
    }

    foreach (Work::all() as $w) {
        $check("work {$w->id}", [$w->title, $w->type, $w->description], $reference);
    }

    // The reference builds client names as "<prefix> <n>" in script.
    foreach (Client::all() as $c) {
        $check("client {$c->id}", [preg_replace('/\s*\d+$/', '', $c->name)], $reference);
    }

    foreach (Setting::cached() as $group => $values) {
        // `articles`: labels of the articles pages, which the reference does not have.
        if (! in_array($group, ['identity', 'articles'], true)) {
            // The "المقالات" menu link is new copy for the articles feature.
            $leaves = array_values(array_diff(textLeaves($values), ['المقالات']));
            $check("settings.$group", $leaves, $reference);
        }
    }

    expect($missing)->toBe([]);
});
