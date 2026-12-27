<?php

use App\Blocks\BlockRegistry;
use App\Models\Page;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('has a Vue component for every block type, and the other way round', function () {
    $ts = file_get_contents(resource_path('js/blocks/registry.ts'));
    preg_match_all('/^\s{4}([a-z_]+): [A-Za-z]+,$/m', $ts, $m);

    expect($m[1])->toEqualCanonicalizing(app(BlockRegistry::class)->types());
});

it('gives every block type a label and a schema the editor can read', function () {
    foreach (app(BlockRegistry::class)->schemas() as $type => $schema) {
        expect($schema['label'])->not->toBeEmpty();

        foreach ($schema['fields'] as $field) {
            expect($field)->toHaveKeys(['key', 'type', 'label']);
        }
    }
});

it('accepts every seeded page and product block against its schema', function () {
    $registry = app(BlockRegistry::class);

    foreach (Page::all() as $page) {
        expect($registry->validate($page->published_blocks))->toBe($page->published_blocks);
    }

    foreach (Product::all() as $product) {
        expect($registry->validate($product->published_blocks))->toBe($product->published_blocks);
    }
});

it('rejects an unknown block type, a missing field, a too long text and a bad link', function () {
    $registry = app(BlockRegistry::class);
    $hero = collect(Page::where('slug', 'index')->first()->published_blocks)->firstWhere('type', 'hero');

    expect(fn () => $registry->validate([['type' => 'nope'] + $hero]))->toThrow(ValidationException::class);

    $noTagline = $hero;
    unset($noTagline['data']['tagline']);
    expect(fn () => $registry->validate([$noTagline]))->toThrow(ValidationException::class);

    $long = $hero;
    $long['data']['tagline'] = str_repeat('أ', 300);
    expect(fn () => $registry->validate([$long]))->toThrow(ValidationException::class);

    $carousel = collect(Page::where('slug', 'index')->first()->published_blocks)->firstWhere('type', 'featured_products');
    $carousel['data']['all_link']['href'] = 'javascript:alert(1)';
    expect(fn () => $registry->validate([$carousel]))->toThrow(ValidationException::class);
});

it('drops hidden blocks and fills list blocks with their rows', function () {
    $blocks = Page::where('slug', 'index')->first()->published_blocks;
    $blocks[0]['visible'] = false;

    $hydrated = app(BlockRegistry::class)->hydrate($blocks);

    expect(collect($hydrated)->pluck('type')->all())->not->toContain('hero')
        ->and(collect($hydrated)->firstWhere('type', 'products_strip')['items'])->toHaveCount(6)
        ->and(collect($hydrated)->firstWhere('type', 'clients')['items'])->toHaveCount(8);
});
