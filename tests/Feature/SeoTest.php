<?php

use App\Enums\PostStatus;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteIcon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    config(['app.url' => 'https://smartlines.test']);
    $this->admin = User::factory()->admin()->create();
    $this->editor = User::factory()->editor()->create();
});

function livePost(array $attributes = []): Post
{
    static $n = 0;
    $n++;

    return Post::create($attributes + ['title' => "مقال $n", 'slug' => "p-$n", 'excerpt' => "ملخص $n", 'body' => '<p>نص</p>', 'status' => PostStatus::Published, 'published_at' => now()->subHour()]);
}

// ---- Tags on every page: the done-criterion, without JavaScript ---------------------

it('puts the title, description, canonical and social tags in the raw HTML of every page', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)
        ->toMatch('~<title[^>]*>[^<]+</title>~u')
        ->toMatch('~<meta [^>]*name="description" content="[^"]+"~')
        ->toMatch('~<link [^>]*rel="canonical" href="https://smartlines\.test/~')
        ->toContain('property="og:title"')
        ->toContain('property="og:description"')
        ->toContain('property="og:url"')
        ->toContain('name="twitter:card"')
        ->toContain('name="twitter:title"');
})->with(['/', '/products', '/products/store', '/services', '/works', '/about', '/contact', '/privacy', '/terms', '/usage', '/risk', '/articles']);

it('uses what the team wrote for a page, then falls back to the defaults', function () {
    Page::where('slug', 'about')->first()->seo()->updateOrCreate([], [
        'title' => 'عنوان مخصص', 'description' => 'وصف مخصص', 'og_title' => 'عنوان المشاركة', 'canonical_url' => 'https://other.test/about',
    ]);

    $this->get('/about')->assertInertia(fn (Assert $p) => $p
        ->where('seo.title', 'عنوان مخصص')
        ->where('seo.description', 'وصف مخصص')
        ->where('seo.canonical', 'https://other.test/about')
        ->where('seo.og.title', 'عنوان المشاركة')
        ->where('seo.twitter.title', 'عنوان المشاركة')
        ->where('seo.og.description', 'وصف مخصص'));

    // No custom description: the site default wins over nothing.
    Setting::put('seo', 'default_description', 'وصف الموقع');
    $this->get('/works')->assertInertia(fn (Assert $p) => $p->where('seo.description', 'وصف الموقع')->where('seo.canonical', 'https://smartlines.test/works'));
});

it('describes a product from its summary and an article from its excerpt', function () {
    $product = Product::where('slug', 'store')->first();
    $product->update(['card_summary' => 'ملخص المنتج']);
    $post = livePost(['slug' => 'seo-post', 'excerpt' => 'مقتطف المقال']);

    $this->get('/products/store')->assertInertia(fn (Assert $p) => $p->where('seo.description', 'ملخص المنتج'));
    $this->get('/articles/seo-post')->assertInertia(fn (Assert $p) => $p
        ->where('seo.description', 'مقتطف المقال')->where('seo.og.type', 'article'));
});

it('keeps the canonical of a listing page free of ?page=1 and keeps the category', function () {
    $this->get('/articles')->assertInertia(fn (Assert $p) => $p->where('seo.canonical', 'https://smartlines.test/articles'));
});

it('hides a page from search when it is flagged no-index', function () {
    Page::where('slug', 'risk')->first()->seo()->updateOrCreate([], ['no_index' => true]);

    expect($this->get('/risk')->getContent())->toContain('name="robots" content="noindex"');
});

// ---- JSON-LD ------------------------------------------------------------------------

it('adds Organization to the home page, BreadcrumbList to inner pages and Article to articles', function () {
    $types = fn (string $path) => collect($this->get($path)->viewData('page')['props']['seo']['json_ld'])->pluck('@type')->all();

    expect($types('/'))->toBe(['Organization'])
        ->and($types('/about'))->toBe(['BreadcrumbList'])
        ->and($types('/products/store'))->toBe(['BreadcrumbList']);

    livePost(['slug' => 'ld']);
    expect($types('/articles/ld'))->toBe(['BreadcrumbList', 'Article']);
});

it('prints the JSON-LD safely in the page source', function () {
    $post = livePost(['slug' => 'xss-ld', 'title' => 'a</script><script>alert(1)</script>']);

    $html = $this->get('/articles/xss-ld')->getContent();
    preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);

    expect($m[1])->toHaveCount(2)
        ->and($html)->not->toContain('<script>alert(1)')
        ->and(json_decode($m[1][1], true)['headline'])->toBe($post->title);

    $crumbs = json_decode($m[1][0], true);
    expect($crumbs['itemListElement'][2]['item'])->toBe('https://smartlines.test/articles/xss-ld')
        ->and($crumbs['itemListElement'][2]['position'])->toBe(3);
});

it('describes the article with its dates and image', function () {
    livePost(['slug' => 'dated']);

    $article = collect($this->get('/articles/dated')->viewData('page')['props']['seo']['json_ld'])->firstWhere('@type', 'Article');

    expect($article)->toHaveKeys(['headline', 'datePublished', 'dateModified', 'author', 'publisher', 'mainEntityOfPage'])
        ->and($article['inLanguage'])->toBe('ar');
});

// ---- sitemap.xml and robots.txt -----------------------------------------------------

it('builds the sitemap from what is visible', function () {
    livePost(['slug' => 'shown']);
    livePost(['slug' => 'draft-one', 'status' => PostStatus::Draft, 'published_at' => null]);
    livePost(['slug' => 'later', 'status' => PostStatus::Scheduled, 'published_at' => now()->addDay()]);
    livePost(['slug' => 'مقال-عربي']);
    Product::where('slug', 'store')->update(['is_visible' => false]);
    Page::where('slug', 'risk')->first()->seo()->updateOrCreate([], ['no_index' => true]);

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $xml = simplexml_load_string($response->getContent());
    $locs = array_map(fn ($u) => (string) $u->loc, iterator_to_array($xml->url, false));

    expect($locs)->toContain('https://smartlines.test/', 'https://smartlines.test/about', 'https://smartlines.test/articles', 'https://smartlines.test/articles/shown', 'https://smartlines.test/articles/'.rawurlencode('مقال-عربي'))
        ->not->toContain('https://smartlines.test/articles/draft-one')
        ->not->toContain('https://smartlines.test/articles/later')
        ->not->toContain('https://smartlines.test/products/store')
        ->not->toContain('https://smartlines.test/risk');
});

it('serves robots.txt with the sitemap and the closed areas', function () {
    Setting::put('seo', 'robots_disallow', ['/private']);

    $this->get('/robots.txt')->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Disallow: /admin', false)
        ->assertSee('Disallow: /private', false)
        ->assertSee('Sitemap: https://smartlines.test/sitemap.xml', false);
});

it('can close the whole site to search engines', function () {
    Setting::put('seo', 'robots_block_all', true);

    $this->get('/robots.txt')->assertSee('Disallow: /', false)->assertDontSee('Allow: /', false);
    expect($this->get('/')->getContent())->toContain('content="noindex"');
    expect(simplexml_load_string($this->get('/sitemap.xml')->getContent())->url)->toHaveCount(0);
});

// ---- 301 redirects -------------------------------------------------------------------

it('redirects an old path with a 301 and keeps the query string', function () {
    Redirect::create(['from_path' => '/old-page', 'to_path' => '/about', 'status_code' => 301, 'is_active' => true]);

    $this->get('/old-page')->assertStatus(301)->assertRedirect('/about');
    $this->get('/old-page/?utm=x')->assertStatus(301)->assertRedirect('/about?utm=x');
});

it('redirects an old Arabic path and an external target', function () {
    Redirect::create(['from_path' => '/مقال-قديم', 'to_path' => 'https://example.org/new', 'status_code' => 302, 'is_active' => true]);

    $this->get('/'.rawurlencode('مقال-قديم'))->assertStatus(302)->assertRedirect('https://example.org/new');
});

it('ignores inactive rules and never redirects a write', function () {
    $r = Redirect::create(['from_path' => '/gone', 'to_path' => '/about', 'status_code' => 301, 'is_active' => false]);
    $this->get('/gone')->assertNotFound();

    $r->update(['is_active' => true]);
    $this->get('/gone')->assertStatus(301);

    $this->post('/gone')->assertStatus(404);
});

it('refreshes the cached rules when one changes', function () {
    $r = Redirect::create(['from_path' => '/a', 'to_path' => '/about', 'status_code' => 301, 'is_active' => true]);
    $this->get('/a')->assertRedirect('/about');

    $r->update(['to_path' => '/works']);
    $this->get('/a')->assertRedirect('/works');

    $r->delete();
    $this->get('/a')->assertNotFound();
});

it('manages redirects from the dashboard, for admins only', function () {
    $this->actingAs($this->admin)->post('/admin/redirects', ['from_path' => 'old', 'to_path' => '/about', 'is_active' => true])
        ->assertSessionHasNoErrors();

    $rule = Redirect::first();
    expect($rule->from_path)->toBe('/old')->and($rule->status_code)->toBe(301);

    $this->actingAs($this->admin)->put("/admin/redirects/{$rule->id}", ['from_path' => '/old', 'to_path' => '/works', 'status_code' => 302, 'is_active' => true]);
    expect($rule->fresh()->to_path)->toBe('/works');

    $this->actingAs($this->editor)->get('/admin/redirects')->assertForbidden();
    $this->actingAs($this->editor)->post('/admin/redirects', ['from_path' => '/x', 'to_path' => '/y', 'is_active' => true])->assertForbidden();
    $this->actingAs($this->editor)->delete("/admin/redirects/{$rule->id}")->assertForbidden();

    $this->actingAs($this->admin)->delete("/admin/redirects/{$rule->id}");
    expect(Redirect::count())->toBe(0);
});

it('validates redirects', function (array $data, string $field) {
    Redirect::create(['from_path' => '/taken', 'to_path' => '/about', 'status_code' => 301, 'is_active' => true]);
    Redirect::create(['from_path' => '/b', 'to_path' => '/a', 'status_code' => 301, 'is_active' => true]);

    $this->actingAs($this->admin)->post('/admin/redirects', $data + ['status_code' => 301, 'is_active' => true])->assertSessionHasErrors($field);
})->with([
    'duplicate' => [['from_path' => '/taken', 'to_path' => '/x'], 'from_path'],
    'to itself' => [['from_path' => '/a', 'to_path' => '/a/'], 'to_path'],
    'loop' => [['from_path' => '/a', 'to_path' => '/b'], 'to_path'],
    'admin path' => [['from_path' => '/admin/users', 'to_path' => '/x'], 'from_path'],
    'query in source' => [['from_path' => '/a?b=1', 'to_path' => '/x'], 'from_path'],
    'javascript target' => [['from_path' => '/z', 'to_path' => 'javascript:alert(1)'], 'to_path'],
    'protocol-relative target' => [['from_path' => '/z', 'to_path' => '//evil.test'], 'to_path'],
    'bad status' => [['from_path' => '/z', 'to_path' => '/x', 'status_code' => 307], 'status_code'],
]);

// ---- Analytics ID only ---------------------------------------------------------------

it('builds the analytics snippet from a GA4 or Tag Manager ID, on the public site only', function () {
    $this->actingAs($this->admin)->put('/admin/seo', ['analytics_id' => 'g-abc123xyz9', 'robots_block_all' => false])->assertSessionHasNoErrors();
    expect(Setting::get('seo', 'analytics_id'))->toBe('G-ABC123XYZ9');

    expect($this->get('/')->getContent())->toContain('googletagmanager.com/gtag/js?id=G-ABC123XYZ9');
    expect($this->actingAs($this->admin)->get('/admin/seo')->getContent())->not->toContain('googletagmanager.com/gtag');

    $this->actingAs($this->admin)->put('/admin/seo', ['analytics_id' => 'GTM-ABCD123', 'robots_block_all' => false]);
    expect($this->get('/')->getContent())->toContain('gtm.js')->toContain("'GTM-ABCD123'");
});

it('rejects anything but an ID in the analytics field', function (string $value) {
    $this->actingAs($this->admin)->put('/admin/seo', ['analytics_id' => $value, 'robots_block_all' => false])->assertSessionHasErrors('analytics_id');

    expect(Setting::get('seo', 'analytics_id'))->toBeNull();
})->with([
    '<script>alert(1)</script>',
    "G-ABC123');alert(1);//",
    'https://www.googletagmanager.com/gtag/js?id=G-ABC123XYZ9',
    'UA-12345-1',
    'G-',
]);

it('never prints a stored value that is not an ID', function () {
    Setting::put('seo', 'analytics_id', '</script><script>alert(1)</script>');

    expect($this->get('/')->getContent())->not->toContain('alert(1)');
});

// ---- SEO section permissions and meta ------------------------------------------------

it('keeps the SEO section to admins', function () {
    $this->actingAs($this->editor)->get('/admin/seo')->assertForbidden();
    $this->actingAs($this->editor)->put('/admin/seo', ['robots_block_all' => false])->assertForbidden();
    $this->actingAs($this->editor)->get('/admin/seo/meta/page/1')->assertForbidden();
    $this->actingAs($this->editor)->put('/admin/seo/meta/page/1', ['no_index' => false])->assertForbidden();
    $this->actingAs($this->admin)->get('/admin/seo')->assertOk();
});

it('saves the meta of a page, a product and an article', function () {
    $post = livePost();
    $product = Product::where('slug', 'store')->first();
    $page = Page::where('slug', 'about')->first();

    foreach ([['page', $page], ['product', $product], ['post', $post]] as [$type, $model]) {
        $this->actingAs($this->admin)->put("/admin/seo/meta/{$type}/{$model->id}", [
            'title' => "عنوان $type", 'description' => 'وصف', 'canonical_url' => '', 'no_index' => false,
        ])->assertSessionHasNoErrors();

        expect($model->fresh()->seo->title)->toBe("عنوان $type");
    }

    $this->actingAs($this->admin)->get("/admin/seo/meta/post/{$post->id}")->assertInertia(fn (Assert $p) => $p->where('meta.title', 'عنوان post'));
    $this->actingAs($this->admin)->get('/admin/seo/meta/user/1')->assertNotFound();
    $this->actingAs($this->admin)->put("/admin/seo/meta/page/{$page->id}", ['no_index' => false, 'canonical_url' => 'javascript:alert(1)'])->assertSessionHasErrors('canonical_url');
});

it('saves the defaults and the robots rules', function () {
    $this->actingAs($this->admin)->put('/admin/seo', [
        'default_description' => 'وصف عام', 'twitter_site' => '@smartlines', 'robots_block_all' => false, 'robots_disallow' => "/private\n\n /tmp ",
    ])->assertSessionHasNoErrors();

    expect(Setting::get('seo', 'default_description'))->toBe('وصف عام')
        ->and(Setting::get('seo', 'twitter_site'))->toBe('smartlines')
        ->and(Setting::get('seo', 'robots_disallow'))->toBe(['/private', '/tmp']);

    $this->get('/about')->assertInertia(fn (Assert $p) => $p->where('seo.twitter.site', '@smartlines'));
});

// ---------------------------------------------------------------- link previews (WhatsApp, Telegram, X)

it('always gives a shared link a picture and a description, even with no SEO image set', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('property="og:image" content="'.rtrim(config('app.url'), '/').'/icons/share-default.png"')
        ->toContain('property="og:image:width" content="1200"')
        ->toContain('property="og:image:height" content="630"')
        ->toContain('property="og:description"')
        ->toContain('name="twitter:card" content="summary_large_image"');
    expect(public_path('icons/share-default.png'))->toBeFile();
});

it('shares the uploaded site icon when there is no other picture', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create())
        ->post('/admin/settings/icon', ['icon' => UploadedFile::fake()->image('a.png', 400, 400)]);
    auth()->logout();

    $this->get('/')->assertSee(SiteIcon::url(512), false)->assertSee('name="twitter:card" content="summary"', false);
});

it('uses a mid-size picture of the page image so the preview stays light', function () {
    $media = Media::create(['disk' => 'public', 'path' => 'm/1600.webp', 'filename' => 'x', 'mime_type' => 'image/webp', 'width' => 1600, 'height' => 800, 'alt' => 'x',
        'variants' => [['width' => 320, 'height' => 160, 'path' => 'm/320.webp', 'size' => 1], ['width' => 1024, 'height' => 512, 'path' => 'm/1024.webp', 'size' => 1], ['width' => 1600, 'height' => 800, 'path' => 'm/1600.webp', 'size' => 1]]]);
    Setting::put('seo', 'default_og_image_id', $media->id);

    $this->get('/')->assertSee('m/1024.webp', false)->assertSee('property="og:image:width" content="1024"', false)->assertDontSee('m/1600.webp', false);
});
