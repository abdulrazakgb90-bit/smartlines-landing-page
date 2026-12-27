<?php

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->editor = User::factory()->editor()->create();
});

afterEach(fn () => Carbon::setTestNow());

function post(array $attributes = []): Post
{
    static $n = 0;
    $n++;

    return Post::create($attributes + [
        'title' => "مقال $n",
        'slug' => "post-$n",
        'excerpt' => "ملخص $n",
        'body' => '<p>نص</p>',
        'status' => PostStatus::Published,
        'published_at' => now()->subHour(),
    ]);
}

function postData(array $overrides = []): array
{
    return $overrides + ['title' => 'مقال جديد', 'slug' => '', 'body' => '<p>نص</p>', 'status' => 'draft', 'tags' => []];
}

// ---- The done-criterion -------------------------------------------------------------

it('does not show a scheduled article before its time in Asia/Riyadh, and shows it after', function () {
    // 09:30 in Riyadh is 06:30 UTC.
    $this->actingAs($this->editor)->post('/admin/posts', postData([
        'slug' => 'later',
        'status' => 'scheduled',
        'published_at' => '2026-12-30T09:30',
    ]))->assertSessionHasNoErrors();

    $post = Post::where('slug', 'later')->firstOrFail();
    expect($post->published_at->getTimestamp())->toBe(Carbon::parse('2026-12-30 06:30:00', 'UTC')->getTimestamp());

    auth()->logout();

    // One minute before, in Riyadh time.
    Carbon::setTestNow(Carbon::parse('2026-12-30 09:29:00', 'Asia/Riyadh'));
    $this->get('/articles/later')->assertNotFound();
    $this->get('/articles')->assertInertia(fn (Assert $p) => $p->has('articles.data', 0));

    // The moment it is due.
    Carbon::setTestNow(Carbon::parse('2026-12-30 09:30:00', 'Asia/Riyadh'));
    $this->get('/articles/later')->assertOk();
    $this->get('/articles')->assertInertia(fn (Assert $p) => $p->has('articles.data', 1)->where('articles.data.0.slug', 'later'));
});

it('reads the schedule in Riyadh even when the app timezone is another one', function () {
    config(['app.timezone' => 'UTC']);
    date_default_timezone_set('UTC');

    $this->actingAs($this->editor)->post('/admin/posts', postData(['slug' => 'utc', 'status' => 'scheduled', 'published_at' => '2026-12-30T09:30']));

    expect(Post::where('slug', 'utc')->first()->published_at->getTimestamp())
        ->toBe(Carbon::parse('2026-12-30 09:30:00', 'Asia/Riyadh')->getTimestamp());

    date_default_timezone_set('Asia/Riyadh');
});

it('shows the schedule back to the editor in Riyadh time', function () {
    $post = post(['status' => PostStatus::Scheduled, 'published_at' => Carbon::parse('2099-01-02 09:30', 'Asia/Riyadh')]);

    $this->actingAs($this->editor)->get("/admin/posts/{$post->id}/edit")
        ->assertInertia(fn (Assert $p) => $p->where('post.published_at', '2099-01-02T09:30')->where('post.is_live', false));
});

it('keeps drafts private and requires a future time for a schedule', function () {
    $draft = post(['status' => PostStatus::Draft, 'published_at' => null, 'slug' => 'secret']);
    $this->get("/articles/{$draft->slug}")->assertNotFound();

    $this->actingAs($this->editor)->post('/admin/posts', postData(['status' => 'scheduled']))->assertSessionHasErrors('published_at');
    $this->actingAs($this->editor)->post('/admin/posts', postData(['status' => 'scheduled', 'published_at' => '2020-01-01T10:00']))->assertSessionHasErrors('published_at');
});

it('publishes now and keeps the original date on later edits', function () {
    Carbon::setTestNow('2026-12-27 10:00:00');
    $this->actingAs($this->editor)->post('/admin/posts', postData(['slug' => 'now', 'status' => 'published']));
    $post = Post::where('slug', 'now')->first();
    expect($post->published_at->equalTo(now()))->toBeTrue();

    Carbon::setTestNow('2026-12-28 10:00:00');
    $this->actingAs($this->editor)->put("/admin/posts/{$post->id}", postData(['slug' => 'now', 'title' => 'معدل', 'status' => 'published']));

    expect($post->fresh()->published_at->toDateString())->toBe('2026-12-27')->and($post->fresh()->title)->toBe('معدل');
});

it('unpublishing clears the date and hides the article', function () {
    $post = post();
    $this->actingAs($this->editor)->put("/admin/posts/{$post->id}", postData(['slug' => $post->slug, 'status' => 'draft']));

    expect($post->fresh()->published_at)->toBeNull();
    $this->get("/articles/{$post->slug}")->assertNotFound();
});

// ---- Sanitising ---------------------------------------------------------------------

it('sanitises the body on the server', function () {
    $this->actingAs($this->editor)->post('/admin/posts', postData([
        'slug' => 'xss',
        'status' => 'published',
        'body' => '<p onclick="x()">مرحبا</p><script>alert(1)</script><a href="javascript:alert(1)">bad</a><iframe src="https://evil.test"></iframe>',
    ]));

    $body = Post::where('slug', 'xss')->first()->body;

    expect($body)->toBe('<p>مرحبا</p><a>bad</a>');
    $this->get('/articles/xss')->assertInertia(fn (Assert $p) => $p->where('article.body', '<p>مرحبا</p><a>bad</a>'));
});

it('sanitises a body written outside the form too', function () {
    expect(post(['body' => '<p>a</p><script>x</script>'])->body)->toBe('<p>a</p>');
});

// ---- Public listing -----------------------------------------------------------------

it('paginates the listing and filters by category', function () {
    $news = Category::create(['name' => 'أخبار', 'slug' => 'news']);
    $tips = Category::create(['name' => 'نصائح', 'slug' => 'tips']);
    Category::create(['name' => 'فارغ', 'slug' => 'empty']);

    foreach (range(1, 11) as $i) {
        post(['category_id' => $news->id, 'published_at' => now()->subMinutes($i)]);
    }
    post(['category_id' => $tips->id]);

    $this->get('/articles')->assertInertia(fn (Assert $p) => $p
        ->has('articles.data', 9)
        ->where('articles.meta.last_page', 2)
        ->has('categories', 2));

    $this->get('/articles?page=2')->assertInertia(fn (Assert $p) => $p->has('articles.data', 3));

    $this->get('/articles?category=tips')->assertInertia(fn (Assert $p) => $p
        ->has('articles.data', 1)->where('activeCategory', 'tips')->where('articles.data.0.category', 'نصائح'));

    $this->get('/articles?category=nope')->assertNotFound();
});

it('does not count scheduled or draft articles in a category', function () {
    $c = Category::create(['name' => 'جديد', 'slug' => 'new']);
    post(['category_id' => $c->id, 'status' => PostStatus::Scheduled, 'published_at' => now()->addDay()]);

    $this->get('/articles')->assertInertia(fn (Assert $p) => $p->has('categories', 0));
    $this->get('/articles?category=new')->assertNotFound();
});

it('lists the newest article first', function () {
    post(['slug' => 'old', 'published_at' => now()->subDays(3)]);
    post(['slug' => 'new', 'published_at' => now()->subDay()]);

    $this->get('/articles')->assertInertia(fn (Assert $p) => $p->where('articles.data.0.slug', 'new')->where('articles.data.1.slug', 'old'));
});

// ---- Article page and related -------------------------------------------------------

it('shows related articles: same category, then shared tags, never itself or hidden ones', function () {
    $c = Category::create(['name' => 'أخبار', 'slug' => 'news']);
    $tag = Tag::create(['name' => 'جوال', 'slug' => 'mobile']);

    $main = post(['slug' => 'main', 'category_id' => $c->id]);
    $main->tags()->attach($tag);
    post(['slug' => 'same-cat', 'category_id' => $c->id]);
    $tagged = post(['slug' => 'tagged']);
    $tagged->tags()->attach($tag);
    post(['slug' => 'other']);
    post(['slug' => 'hidden', 'category_id' => $c->id, 'status' => PostStatus::Scheduled, 'published_at' => now()->addDay()]);
    post(['slug' => 'draft', 'category_id' => $c->id, 'status' => PostStatus::Draft, 'published_at' => null]);

    $this->get('/articles/main')->assertInertia(fn (Assert $p) => $p
        ->has('related', 3)
        ->where('related.0.slug', 'same-cat')
        ->where('related.1.slug', 'tagged')
        ->where('related.2.slug', 'other'));
});

it('serves an article with an Arabic slug', function () {
    post(['slug' => 'مقال-عربي']);

    $this->get('/articles/'.rawurlencode('مقال-عربي'))->assertOk();
});

it('links "المقالات" in the header and the footer', function () {
    $this->get('/')->assertInertia(fn (Assert $p) => $p
        ->where('site.nav', fn ($nav) => collect($nav)->contains(fn ($i) => $i['href'] === '/articles' && $i['label'] === 'المقالات'))
        ->where('site.footer.links', fn ($l) => collect($l)->contains(fn ($i) => $i['href'] === '/articles' && $i['label'] === 'المقالات')));
});

// ---- Admin permissions --------------------------------------------------------------

it('lets editors and admins manage articles but not guests', function () {
    $admin = User::factory()->admin()->create();
    $post = post();

    $this->get('/admin/posts')->assertRedirect(route('login'));

    foreach ([$this->editor, $admin] as $user) {
        $this->actingAs($user)->get('/admin/posts')->assertOk();
        $this->actingAs($user)->get('/admin/posts/create')->assertOk();
        $this->actingAs($user)->get("/admin/posts/{$post->id}/edit")->assertOk();
        $this->actingAs($user)->get('/admin/categories')->assertOk();
    }
});

it('refuses every write to guests', function () {
    $post = post();

    $this->post('/admin/posts', postData())->assertRedirect(route('login'));
    $this->put("/admin/posts/{$post->id}", postData())->assertRedirect(route('login'));
    $this->delete("/admin/posts/{$post->id}")->assertRedirect(route('login'));
    $this->post('/admin/categories', ['name' => 'x'])->assertRedirect(route('login'));

    expect(Post::count())->toBe(1)->and(Category::count())->toBe(0);
});

it('validates articles', function (array $overrides, string $field) {
    post(['slug' => 'taken']);

    $this->actingAs($this->editor)->post('/admin/posts', postData($overrides))->assertSessionHasErrors($field);
})->with([
    'no title' => [['title' => ''], 'title'],
    'duplicate slug' => [['slug' => 'taken'], 'slug'],
    'bad slug' => [['slug' => 'a b/c'], 'slug'],
    'bad status' => [['status' => 'live'], 'status'],
    'missing category' => [['category_id' => 999], 'category_id'],
    'missing cover' => [['cover_id' => 999], 'cover_id'],
    'too many tags' => [['tags' => array_map(fn ($i) => "t$i", range(1, 16))], 'tags'],
]);

it('builds the slug from the title and syncs tags without duplicates', function () {
    $this->actingAs($this->editor)->post('/admin/posts', postData(['title' => 'أهلا بكم', 'tags' => ['جوال', 'جوال ', 'أمن']]));

    $post = Post::where('title', 'أهلا بكم')->firstOrFail();

    expect($post->slug)->toBe('أهلا-بكم')
        ->and($post->tags->pluck('name')->sort()->values()->all())->toBe(['أمن', 'جوال'])
        ->and($post->author_id)->toBe($this->editor->id);

    $this->actingAs($this->editor)->put("/admin/posts/{$post->id}", postData(['slug' => $post->slug, 'tags' => ['أمن']]));
    expect($post->fresh()->tags->pluck('name')->all())->toBe(['أمن']);
});

it('manages categories and keeps articles when one is deleted', function () {
    $this->actingAs($this->editor)->post('/admin/categories', ['name' => 'تقنية'])->assertSessionHasNoErrors();
    $category = Category::where('name', 'تقنية')->firstOrFail();
    expect($category->slug)->toBe('تقنية');

    $this->actingAs($this->editor)->put("/admin/categories/{$category->id}", ['name' => 'تقنية 2', 'slug' => 'tech']);
    expect($category->fresh()->slug)->toBe('tech');

    $post = post(['category_id' => $category->id]);
    $this->actingAs($this->editor)->delete("/admin/categories/{$category->id}");

    expect(Category::count())->toBe(0)->and($post->fresh()->category_id)->toBeNull();
});

it('deletes an article', function () {
    $post = post();
    $this->actingAs($this->editor)->delete("/admin/posts/{$post->id}")->assertRedirect('/admin/posts');

    expect(Post::count())->toBe(0);
});
