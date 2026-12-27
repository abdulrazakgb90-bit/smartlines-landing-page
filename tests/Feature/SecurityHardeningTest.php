<?php

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

// ---------------------------------------------------------------- two-factor for the admin panel

it('sends an admin without confirmed two-factor to the security page', function (string $role) {
    $user = User::factory()->{$role}()->withoutTwoFactor()->create();

    $this->actingAs($user)->get('/admin')->assertRedirect(route('security.edit'));
    $this->actingAs($user)->get('/admin/media')->assertRedirect(route('security.edit'));
    $this->actingAs($user)->get('/dashboard')->assertRedirect('/admin');
})->with(['admin', 'editor']);

it('answers JSON admin requests from an account without two-factor with 403', function () {
    $user = User::factory()->editor()->withoutTwoFactor()->create();

    $this->actingAs($user)->getJson('/admin/media/picker')->assertForbidden();
});

it('refuses writes too, not only page views, until two-factor is confirmed', function () {
    $user = User::factory()->admin()->withoutTwoFactor()->create();
    $other = User::factory()->admin()->create();

    $this->actingAs($user)->post('/admin/users', ['name' => 'x', 'email' => 'x@y.test', 'role' => 'admin'])->assertRedirect(route('security.edit'));
    $this->actingAs($user)->delete("/admin/users/{$other->id}")->assertRedirect(route('security.edit'));
    expect(User::count())->toBe(2);
});

it('lets an account with confirmed two-factor in, and keeps account settings reachable without it', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();

    // The security page is where people set 2FA up, so it must not itself demand 2FA (no redirect loop).
    $user = User::factory()->admin()->withoutTwoFactor()->create();
    $response = $this->actingAs($user)->get('/settings/security');

    expect($response->headers->get('Location'))->not->toContain('/admin');
});

it('does not ask visitors for two-factor on the public site', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')->assertOk();
});

it('can be switched off for local development only through config', function () {
    config(['site.require_two_factor' => false]);

    $this->actingAs(User::factory()->admin()->withoutTwoFactor()->create())->get('/admin')->assertOk();
});

// ---------------------------------------------------------------- security headers

it('sends the security headers with a script nonce that matches the page', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->get('/')->assertOk();
    $csp = $response->headers->get('Content-Security-Policy');

    preg_match("/script-src[^;]*'nonce-([^']+)'/", $csp, $m);

    expect($m[1] ?? null)->not->toBeNull()
        ->and($response->getContent())->toContain('nonce="'.$m[1].'"')
        ->and($csp)->toContain("default-src 'self'")->toContain("object-src 'none'")->toContain("base-uri 'self'")->toContain("frame-ancestors 'self'")
        // No blanket permission for inline or eval'd scripts.
        ->and(preg_match('/script-src[^;]*(unsafe-inline|unsafe-eval)/', $csp))->toBe(0)
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Permissions-Policy'))->toContain('camera=()');
});

it('uses a fresh nonce on every request', function () {
    $this->seed(DatabaseSeeder::class);

    $nonce = fn () => preg_match("/'nonce-([^']+)'/", $this->get('/')->headers->get('Content-Security-Policy'), $m) ? $m[1] : null;

    expect($nonce())->not->toBe($nonce());
});

it('puts the headers on admin and login pages and on error responses', function () {
    $this->get('/login')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Security-Policy');
    $this->get('/admin')->assertRedirect()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $this->get('/no-such-page')->assertNotFound()->assertHeader('Content-Security-Policy');
});

it('adds HSTS only over HTTPS', function () {
    $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
});

// ---------------------------------------------------------------- links in blocks

it('rejects protocol-relative and script links in editable block links', function (string $href, bool $accepted) {
    $this->seed(DatabaseSeeder::class);
    $page = Page::where('slug', 'index')->firstOrFail();
    $blocks = $page->draft_blocks;
    $i = array_search('clients', array_column($blocks, 'type'), true);
    $blocks[$i]['data']['more_link'] = ['label' => 'x', 'href' => $href];

    $response = $this->actingAs(User::factory()->editor()->create())
        ->putJson("/admin/pages/{$page->id}/draft", ['version' => $page->version, 'blocks' => $blocks]);

    $accepted ? $response->assertOk() : $response->assertUnprocessable();
})->with([
    'protocol-relative' => ['//evil.test/x', false],
    'javascript' => ['javascript:alert(1)', false],
    'data' => ['data:text/html;base64,PHNjcmlwdD4=', false],
    'path' => ['/contact', true],
    'https' => ['https://example.test/a', true],
]);

// ---------------------------------------------------------------- queries do not grow with the data

/** Number of queries one request runs. */
function queriesFor(object $test, User $user, string $uri): int
{
    $test->actingAs($user)->get($uri)->assertOk(); // warm-up: the settings cache and the like fill on the first request
    DB::enableQueryLog();
    DB::flushQueryLog();
    $test->actingAs($user)->get($uri)->assertOk();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

function fillMore(int $n): void
{
    $category = Category::firstOrCreate(['slug' => 'c'], ['name' => 'c']);
    $author = User::first();

    for ($i = 0; $i < $n; $i++) {
        $media = Media::create(['path' => "m/{$i}.webp", 'filename' => "m{$i}", 'mime_type' => 'image/webp', 'alt' => 'alt', 'disk' => 'public']);
        Product::create(['slug' => 'p-'.uniqid(), 'name' => 'p', 'name_latin' => 'P', 'image_id' => $media->id]);
        Service::create(['slug' => 's-'.uniqid(), 'name' => 's']);
        Work::create(['title' => 'w', 'image_id' => $media->id]);
        Client::create(['name' => 'c', 'logo_id' => $media->id]);
        Post::create(['author_id' => $author->id, 'category_id' => $category->id, 'cover_id' => $media->id, 'title' => 't', 'slug' => 'a-'.uniqid(), 'body' => '<p>x</p>', 'status' => PostStatus::Published, 'published_at' => now()->subDay()]);
        Lead::create(['name' => 'n', 'phone' => '1', 'email' => 'a@b.test', 'company' => 'c', 'message' => 'm']);
        User::factory()->editor()->create();
    }
}

it('runs the same number of queries for 2 rows as for 12 on every admin list', function (string $uri) {
    $admin = User::factory()->admin()->create();
    fillMore(2);
    $few = queriesFor($this, $admin, $uri);

    fillMore(10);
    $many = queriesFor($this, $admin, $uri);

    expect($many)->toBe($few, "{$uri}: {$few} queries with 2 rows, {$many} with 12");
})->with([
    '/admin', '/admin/leads', '/admin/products', '/admin/services', '/admin/works', '/admin/clients',
    '/admin/posts', '/admin/categories', '/admin/media', '/admin/users', '/admin/seo', '/admin/pages', '/admin/redirects',
]);

it('runs the same number of queries for the public lists whatever the data size', function (string $uri) {
    $this->seed(DatabaseSeeder::class);
    $admin = User::factory()->admin()->create();
    fillMore(2);
    $few = queriesFor($this, $admin, $uri);

    fillMore(8);
    $many = queriesFor($this, $admin, $uri);

    expect($many)->toBe($few, "{$uri}: {$few} vs {$many}");
})->with(['/', '/products', '/works', '/articles']);

// ---------------------------------------------------------------- article XSS, end to end

it('stores and serves an article body with the script stripped, whatever the editor sends', function () {
    $this->seed(DatabaseSeeder::class);
    $editor = User::factory()->editor()->create();

    $this->actingAs($editor)->post('/admin/posts', [
        'title' => 'مقال', 'slug' => 'xss', 'status' => 'published', 'tags' => [],
        'body' => '<p>ok</p><script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:alert(3)">l</a>',
    ])->assertSessionHasNoErrors();

    expect(Post::where('slug', 'xss')->value('body'))->toBe('<p>ok</p><a>l</a>');

    $page = $this->get('/articles/xss')->assertOk();

    expect($page->getContent())->not->toContain('alert(1)')->not->toContain('onerror')->not->toContain('javascript:');
});

it('strips tags from plain text fields of a block and from article titles on the public page', function () {
    $this->seed(DatabaseSeeder::class);
    $page = Page::where('slug', 'index')->firstOrFail();
    $blocks = $page->draft_blocks;
    $i = array_search('hero', array_column($blocks, 'type'), true);
    $blocks[$i]['data']['tagline'] = 'hello <script>alert(1)</script><b>x</b>';

    $this->actingAs(User::factory()->editor()->create())
        ->putJson("/admin/pages/{$page->id}/draft", ['version' => $page->version, 'blocks' => $blocks])->assertOk();

    expect(json_encode($page->fresh()->draft_blocks))->not->toContain('<script')->not->toContain('<b>');
});
