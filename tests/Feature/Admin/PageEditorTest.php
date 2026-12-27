<?php

use App\Blocks\BlockRegistry;
use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->editor = User::factory()->editor()->create(['name' => 'Editor One']);
    $this->other = User::factory()->admin()->create(['name' => 'Admin Two']);
    $this->page = Page::where('slug', 'index')->firstOrFail();
});

/** The seeded home blocks with the hero tagline replaced. */
function blocksWithTagline(Page $page, string $tagline): array
{
    $blocks = $page->draft_blocks;
    $i = array_search('hero', array_column($blocks, 'type'), true);
    $blocks[$i]['data']['tagline'] = $tagline;

    return $blocks;
}

/** Replace the seeded /risk page with a draft that was never published. */
function unpublishedPage(Page $home, string $tagline): Page
{
    Page::where('slug', 'risk')->delete();

    return Page::create(['slug' => 'risk', 'title' => 'x', 'status' => PageStatus::Draft, 'draft_blocks' => blocksWithTagline($home, $tagline)]);
}

function saveDraft(object $test, User $user, Page $page, array $blocks, ?int $version = null)
{
    return $test->actingAs($user)->putJson("/admin/pages/{$page->id}/draft", [
        'version' => $version ?? $page->fresh()->version,
        'blocks' => $blocks,
    ]);
}

// ---------------------------------------------------------------- drafts never reach visitors

it('never shows a visitor draft content, before or after saving a draft', function () {
    saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'DRAFT-ONLY-MARKER'))->assertOk();

    $this->page->refresh();
    expect($this->page->draft_blocks)->not->toEqual($this->page->published_blocks);

    auth()->logout();
    $this->get('/')->assertOk()->assertDontSee('DRAFT-ONLY-MARKER');
    $this->getJson('/')->assertDontSee('DRAFT-ONLY-MARKER');
});

it('returns 404 to visitors for a page that was never published', function () {
    $page = unpublishedPage($this->page, 'NEVER-PUBLISHED');

    $this->get('/risk')->assertNotFound();
    expect($page->published_blocks)->toBeNull();
});

it('turns guests away from every editor endpoint', function () {
    $revision = $this->page->revisions()->create(['blocks' => [], 'note' => null]);
    $id = $this->page->id;

    $this->getJson("/admin/pages/$id/draft")->assertUnauthorized();
    $this->putJson("/admin/pages/$id/draft", ['version' => 1, 'blocks' => []])->assertUnauthorized();
    $this->postJson("/admin/pages/$id/publish", ['version' => 1])->assertUnauthorized();
    $this->getJson("/admin/pages/$id/revisions")->assertUnauthorized();
    $this->postJson("/admin/pages/$id/revisions/{$revision->id}/restore", ['version' => 1])->assertUnauthorized();
    $this->get("/admin/pages/$id/preview")->assertRedirect(route('login'));
});

// ---------------------------------------------------------------- saving drafts

it('saves a draft, bumps the version and leaves the published page alone', function () {
    $live = $this->page->published_blocks;
    $version = $this->page->version;

    saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'مسودة جديدة'))
        ->assertOk()
        ->assertJsonPath('version', $version + 1)
        ->assertJsonPath('page.has_unpublished_changes', true);

    $this->page->refresh();

    expect($this->page->published_blocks)->toEqual($live)
        ->and($this->page->updated_by)->toBe($this->editor->id)
        ->and(collect($this->page->draft_blocks)->firstWhere('type', 'hero')['data']['tagline'])->toBe('مسودة جديدة');
});

it('does not bump the version when nothing changed', function () {
    $version = $this->page->version;

    saveDraft($this, $this->editor, $this->page, $this->page->draft_blocks)->assertOk()->assertJsonPath('version', $version);
});

it('loads the draft with its version and the block schemas', function () {
    $this->actingAs($this->editor)->getJson("/admin/pages/{$this->page->id}/draft")
        ->assertOk()
        ->assertJsonPath('page.slug', 'index')
        ->assertJsonPath('version', $this->page->version)
        ->assertJsonStructure(['blocks', 'schemas' => ['hero' => ['label', 'fields']]]);
});

/** Break the seeded blocks in one named way. */
function breakBlocks(string $case, array $b): array
{
    $at = fn (string $type) => array_search($type, array_column($b, 'type'), true);

    switch ($case) {
        case 'unknown block type': $b[0]['type'] = 'nope';
            break;
        case 'missing required field': unset($b[0]['data']['title_lines']);
            break;
        case 'text too long': $b[0]['data']['tagline'] = str_repeat('أ', 500);
            break;
        case 'javascript link': $b[$at('featured_products')]['data']['all_link']['href'] = 'javascript:alert(1)';
            break;
        case 'missing media file': $b[$at('about') ?: 0]['data']['image'] = 999999;
            break;
        case 'duplicate block ids': $b[1]['id'] = $b[0]['id'];
            break;
        case 'text field that is not a string': $b[0]['data']['tagline'] = ['x'];
            break;
        case 'hidden flag that is not a boolean': $b[0]['visible'] = 'maybe';
            break;
        case 'too many blocks': $b = array_map(fn ($i) => ['id' => "b$i"] + $b[0], range(1, 61));
            break;
    }

    return $b;
}

it('rejects invalid blocks with a 422 and saves nothing', function (string $case) {
    $about = Page::where('slug', 'about')->firstOrFail();
    $page = $case === 'missing media file' ? $about : $this->page;
    $before = $page->draft_blocks;

    saveDraft($this, $this->editor, $page, breakBlocks($case, $page->draft_blocks))->assertUnprocessable();

    expect($page->fresh()->draft_blocks)->toEqual($before)->and($page->fresh()->version)->toBe($page->version);
})->with([
    'unknown block type', 'missing required field', 'text too long', 'javascript link', 'missing media file',
    'duplicate block ids', 'text field that is not a string', 'hidden flag that is not a boolean', 'too many blocks',
]);

it('requires a version and rejects a malformed body', function () {
    $this->actingAs($this->editor)->putJson("/admin/pages/{$this->page->id}/draft", ['blocks' => []])->assertUnprocessable()->assertJsonValidationErrors('version');
    $this->actingAs($this->editor)->putJson("/admin/pages/{$this->page->id}/draft", ['version' => 1])->assertUnprocessable()->assertJsonValidationErrors('blocks');
});

it('strips tags from plain text and drops keys the schema does not know', function () {
    $blocks = blocksWithTagline($this->page, 'مرحبا <script>alert(1)</script><b onclick="x()">بكم</b> <img src=x onerror=alert(2)>');
    $blocks[0]['data']['injected'] = '<script>evil()</script>';
    $blocks[0]['evil'] = 'x';

    $res = saveDraft($this, $this->editor, $this->page, $blocks)->assertOk();

    $saved = collect($this->page->fresh()->draft_blocks)->firstWhere('type', 'hero');
    $tagline = $saved['data']['tagline'];

    expect($tagline)->not->toContain('<')->and($tagline)->toContain('مرحبا')->and($tagline)->toContain('بكم')
        ->and($saved['data'])->not->toHaveKey('injected')
        ->and($saved)->not->toHaveKey('evil')
        ->and(collect($res->json('blocks'))->firstWhere('type', 'hero')['data']['tagline'])->toBe($tagline);
});

it('leaves already valid, seeded blocks unchanged by sanitising', function () {
    $registry = app(BlockRegistry::class);

    foreach (Page::all() as $page) {
        expect($registry->sanitize($page->published_blocks))->toEqual($page->published_blocks);
    }
});

// ---------------------------------------------------------------- conflicts

it('refuses a save made from an old version and keeps the other user\'s work', function () {
    $loaded = $this->page->version;

    saveDraft($this, $this->other, $this->page, blocksWithTagline($this->page, 'ADMIN-EDIT'), $loaded)->assertOk();

    saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'EDITOR-STALE-EDIT'), $loaded)
        ->assertStatus(409)
        ->assertJsonPath('current_version', $loaded + 1)
        ->assertJsonPath('updated_by', 'Admin Two')
        ->assertJsonStructure(['message', 'blocks']);

    $tagline = collect($this->page->fresh()->draft_blocks)->firstWhere('type', 'hero')['data']['tagline'];
    expect($tagline)->toBe('ADMIN-EDIT');
});

it('lets the same user keep saving by using the version it was given', function () {
    $r1 = saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'one'))->assertOk();
    saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'two'), $r1->json('version'))->assertOk();

    // Replaying the first save is now stale.
    saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'one'), $r1->json('version') - 1)->assertStatus(409);
});

it('refuses to publish or restore from an old version', function () {
    $loaded = $this->page->version;
    $revision = $this->page->revisions()->create(['blocks' => $this->page->draft_blocks]);

    saveDraft($this, $this->other, $this->page, blocksWithTagline($this->page, 'newer'), $loaded)->assertOk();
    $live = $this->page->fresh()->published_blocks;

    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $loaded])->assertStatus(409);
    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/revisions/{$revision->id}/restore", ['version' => $loaded])->assertStatus(409);

    expect($this->page->fresh()->published_blocks)->toEqual($live)
        ->and($this->page->fresh()->revisions)->toHaveCount(1);
});

// ---------------------------------------------------------------- publishing

it('publishes the draft: visitors see it, a revision is kept, status stays published', function () {
    $saved = saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'PUBLISHED-MARKER'))->assertOk();

    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $saved->json('version'), 'note' => 'تحديث العنوان'])
        ->assertOk()
        ->assertJsonPath('page.has_unpublished_changes', false)
        ->assertJsonPath('page.status', 'published');

    $this->page->refresh();
    expect($this->page->revisions)->toHaveCount(1)
        ->and($this->page->revisions->first()->note)->toBe('تحديث العنوان')
        ->and($this->page->revisions->first()->user_id)->toBe($this->editor->id);

    auth()->logout();
    $this->get('/')->assertSee('PUBLISHED-MARKER');
});

it('publishes a never-published page and makes it reachable', function () {
    $page = unpublishedPage($this->page, 'NOW-LIVE');

    $this->actingAs($this->editor)->postJson("/admin/pages/{$page->id}/publish", ['version' => 1])->assertOk();

    auth()->logout();
    $this->get('/risk')->assertOk()->assertSee('NOW-LIVE');
});

it('does not publish a stored draft that no longer passes validation', function () {
    $blocks = $this->page->draft_blocks;
    $blocks[0]['type'] = 'removed_block_type';
    $this->page->update(['draft_blocks' => $blocks]);
    $live = $this->page->published_blocks;

    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $this->page->version])->assertUnprocessable();

    expect($this->page->fresh()->published_blocks)->toEqual($live);
});

it('does not add a revision when publishing with no changes', function () {
    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $this->page->version])->assertOk();

    expect($this->page->fresh()->revisions)->toHaveCount(0);
});

// ---------------------------------------------------------------- revisions and restore

it('lists revisions newest first with who made them', function () {
    foreach (['v1', 'v2'] as $tag) {
        $saved = saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, $tag))->assertOk();
        $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $saved->json('version'), 'note' => $tag])->assertOk();
        $this->page->refresh();
    }

    $list = $this->actingAs($this->editor)->getJson("/admin/pages/{$this->page->id}/revisions")->assertOk()->json('revisions');

    expect($list)->toHaveCount(2)
        ->and($list[0]['note'])->toBe('v2')->and($list[0]['is_published'])->toBeTrue()
        ->and($list[1]['note'])->toBe('v1')->and($list[1]['is_published'])->toBeFalse()
        ->and($list[0]['user'])->toBe('Editor One')
        ->and($list[0])->not->toHaveKey('blocks');
});

it('restores a revision into the draft only, bumps the version and keeps unpublished work', function () {
    $s1 = saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'FIRST'))->assertOk();
    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $s1->json('version')])->assertOk();
    $first = $this->page->fresh()->revisions->first();

    $s2 = saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'SECOND-UNPUBLISHED'))->assertOk();

    $res = $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/revisions/{$first->id}/restore", ['version' => $s2->json('version')])
        ->assertOk()
        ->assertJsonPath('version', $s2->json('version') + 1)
        ->assertJsonPath('page.has_unpublished_changes', false);

    $this->page->refresh();
    $tag = fn (array $b) => collect($b)->firstWhere('type', 'hero')['data']['tagline'];

    expect($tag($this->page->draft_blocks))->toBe('FIRST')
        ->and($tag($res->json('blocks')))->toBe('FIRST')
        // The unpublished "SECOND" draft was snapshotted so the restore can be undone.
        ->and($this->page->revisions->map(fn ($r) => $tag($r->blocks))->all())->toContain('SECOND-UNPUBLISHED');
});

it('restores into the draft without changing what visitors see', function () {
    $s1 = saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'OLD-LIVE'))->assertOk();
    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $s1->json('version')])->assertOk();
    $old = $this->page->fresh()->revisions->first();

    $s2 = saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'NEW-LIVE'))->assertOk();
    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/publish", ['version' => $s2->json('version')])->assertOk();

    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/revisions/{$old->id}/restore", ['version' => $this->page->fresh()->version])->assertOk();

    auth()->logout();
    $this->get('/')->assertSee('NEW-LIVE')->assertDontSee('OLD-LIVE');
});

it('cannot restore a revision that belongs to another page', function () {
    $about = Page::where('slug', 'about')->firstOrFail();
    $foreign = $about->revisions()->create(['blocks' => $about->draft_blocks]);

    $this->actingAs($this->editor)->postJson("/admin/pages/{$this->page->id}/revisions/{$foreign->id}/restore", ['version' => $this->page->version])->assertNotFound();
});

it('keeps only the newest revisions', function () {
    for ($i = 0; $i < Page::MAX_REVISIONS + 5; $i++) {
        $this->page->revisions()->create(['blocks' => [], 'note' => "r$i"]);
    }

    $this->page->update(['draft_blocks' => blocksWithTagline($this->page, 'prune')]);
    $this->page->publish($this->editor);

    expect(PageRevision::where('page_id', $this->page->id)->count())->toBe(Page::MAX_REVISIONS);
});

// ---------------------------------------------------------------- preview

it('previews the draft for signed-in editors, marked noindex and uncached', function () {
    saveDraft($this, $this->editor, $this->page, blocksWithTagline($this->page, 'PREVIEW-MARKER'))->assertOk();

    $res = $this->actingAs($this->editor)->get("/admin/pages/{$this->page->id}/preview")
        ->assertOk()
        ->assertSee('PREVIEW-MARKER')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

    expect($res->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');

    $this->actingAs($this->editor)->get("/admin/pages/{$this->page->id}/preview")
        ->assertInertia(fn ($p) => $p->where('seo.no_index', true)->where('page.slug', 'index'));
});

it('previews a page that has never been published, but only when signed in', function () {
    $page = unpublishedPage($this->page, 'SECRET-PREVIEW');

    $this->get("/admin/pages/{$page->id}/preview")->assertRedirect(route('login'));
    $this->get('/risk')->assertNotFound()->assertDontSee('SECRET-PREVIEW');

    $this->actingAs($this->editor)->get("/admin/pages/{$page->id}/preview")->assertOk()->assertSee('SECRET-PREVIEW');
});

it('does not hide the public page from search engines because of the preview', function () {
    auth()->logout();
    $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
});
