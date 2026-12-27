<?php

use App\Blocks\BlockRegistry;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/** The page's Inertia props as plain text (the HTML carries them JSON-escaped). */
function homeProps(object $test): string
{
    return json_encode($test->get('/')->assertOk()->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
}

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->editor = User::factory()->editor()->create();
    $this->page = Page::where('slug', 'index')->firstOrFail();
});

// ---------------------------------------------------------------- who can open the editor

it('sends guests to the login page for the editor screens', function () {
    $this->get('/admin/pages')->assertRedirect(route('login'));
    $this->get("/admin/pages/{$this->page->id}/edit")->assertRedirect(route('login'));
    $this->get("/admin/pages/{$this->page->id}/canvas")->assertRedirect(route('login'));
});

it('lists the pages for an editor', function () {
    $this->actingAs($this->editor)->get('/admin/pages')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pages/Index')
            ->has('pages', Page::count())
            ->where('pages.0.slug', 'index'));
});

// ---------------------------------------------------------------- what the editor loads

it('opens the editor with the draft, the schemas, the images and the table rows', function () {
    $this->actingAs($this->editor)->get("/admin/pages/{$this->page->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/PageEditor')
            ->where('page.id', $this->page->id)
            ->where('version', $this->page->version)
            ->has('blocks', count($this->page->draft_blocks))
            ->has('schemas.values.fields')
            ->has('schemas.values.defaults')
            ->has('items.featured_products')
            ->has('media'));
});

it('gives list fields a default row so the panel can add an item', function () {
    $values = app(BlockRegistry::class)->schemas()['values'];
    $items = collect($values['fields'])->firstWhere('key', 'items');

    expect($items['type'])->toBe('list')
        ->and($items['default'])->toHaveKeys(['icon', 'title', 'text'])
        ->and($items['max'])->toBeGreaterThan(4);
});

it('serves the canvas page for the iframe without letting search engines or caches keep it', function () {
    $response = $this->actingAs($this->editor)->get("/admin/pages/{$this->page->id}/canvas")->assertOk();

    expect($response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

// ---------------------------------------------------------------- the button on the site

it('only tells signed-in editors where the edit button goes', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('editor', null));

    $this->actingAs($this->editor)->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->where('editor.url', "/admin/pages/{$this->page->id}/edit")
            ->has('editor.label'));

    auth()->logout();
    $this->get('/')->assertDontSee('/admin/pages/');
});

// ---------------------------------------------------------------- new sections are valid

it('starts every block type with content the server accepts', function () {
    $registry = app(BlockRegistry::class);

    foreach ($registry->types() as $type) {
        $block = $registry->newBlock($type);

        expect(fn () => $registry->validate([$block]))->not->toThrow(Throwable::class, "new [$type] block is invalid");
    }
});

// ---------------------------------------------------------------- the task's acceptance flow

it('lets an editor change the headline, reorder two sections, add a fifth value and publish', function () {
    $blocks = $this->page->draft_blocks;
    $types = array_column($blocks, 'type');

    $hero = array_search('hero', $types, true);
    $blocks[$hero]['data']['title_lines'] = ['عنوان جديد للصفحة'];

    $valuesAt = array_search('values', $types, true);
    $valuesBlock = $blocks[$valuesAt];
    $before = count($valuesBlock['data']['items']);
    $default = collect(app(BlockRegistry::class)->schemas()['values']['fields'])->firstWhere('key', 'items')['default'];
    $blocks[$valuesAt]['data']['items'][] = ['title' => 'القيمة الخامسة', 'text' => 'وصف القيمة الخامسة'] + $default;

    // Swap two neighbouring sections after the hero.
    [$blocks[1], $blocks[2]] = [$blocks[2], $blocks[1]];
    $swapped = [$blocks[1]['id'], $blocks[2]['id']];

    $this->actingAs($this->editor)
        ->putJson("/admin/pages/{$this->page->id}/draft", ['version' => $this->page->version, 'blocks' => $blocks])
        ->assertOk();

    // Still the old page for visitors.
    auth()->logout();
    expect(homeProps($this))->not->toContain('القيمة الخامسة')->not->toContain('عنوان جديد للصفحة');

    $version = $this->page->fresh()->version;
    $this->actingAs($this->editor)
        ->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $version])
        ->assertOk();

    auth()->logout();
    expect(homeProps($this))->toContain('القيمة الخامسة')->toContain('عنوان جديد للصفحة');

    $published = $this->page->fresh()->published_blocks;

    expect($before)->toBe(4)
        ->and(collect($published)->firstWhere('type', 'values')['data']['items'])->toHaveCount(5)
        ->and([$published[1]['id'], $published[2]['id']])->toBe($swapped);
});

it('keeps the draft untouched when the new section would be invalid', function () {
    $blocks = $this->page->draft_blocks;
    $blocks[] = ['id' => 'x1', 'type' => 'values', 'visible' => true, 'options' => ['background' => null, 'spacing' => null, 'floating' => true], 'data' => ['heading' => '', 'text' => '', 'items' => []]];

    $this->actingAs($this->editor)
        ->putJson("/admin/pages/{$this->page->id}/draft", ['version' => $this->page->version, 'blocks' => $blocks])
        ->assertUnprocessable();

    expect($this->page->fresh()->draft_blocks)->toEqual($this->page->draft_blocks);
});
