<?php

namespace App\Http\Controllers;

use App\Blocks\BlockContext;
use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Support\PageSeo;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    private const PER_PAGE = 9;

    private const RELATED = 3;

    public function index(Request $request): Response
    {
        $categories = Category::query()
            ->withCount(['posts as live_count' => fn ($q) => $q->live()])
            ->orderBy('name')->get()
            ->filter(fn (Category $c) => $c->live_count > 0)->values();

        // An unknown category slug is a 404, not an empty page that looks like a filter with no results.
        $current = $request->query('category') ? $categories->firstWhere('slug', $request->query('category')) : null;
        abort_if($request->query('category') && ! $current, 404);

        $posts = Post::live()->with(['category', 'cover'])
            ->when($current, fn ($q) => $q->where('category_id', $current->id))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        $seoTitle = $this->labels()['title'].($current ? ' - '.$current->name : '');

        return Inertia::render('public/articles/Index', [
            'articles' => [
                'data' => $posts->getCollection()->map(fn (Post $p) => $this->summary($p))->values()->all(),
                'meta' => [
                    'current_page' => $posts->currentPage(),
                    'last_page' => $posts->lastPage(),
                    'prev' => $posts->previousPageUrl(),
                    'next' => $posts->nextPageUrl(),
                    'pages' => collect(range(1, $posts->lastPage()))->map(fn (int $n) => ['n' => $n, 'url' => $posts->url($n)])->all(),
                ],
            ],
            'categories' => $categories->map(fn (Category $c) => ['slug' => $c->slug, 'name' => $c->name])->all(),
            'activeCategory' => $current?->slug,
            'labels' => $this->labels(),
            'seo' => PageSeo::for(null, $seoTitle, [
                'path' => '/articles',
                'query' => ['category' => $current?->slug, 'page' => $posts->currentPage()],
                'breadcrumbs' => [
                    ['name' => PageSeo::homeLabel(), 'path' => '/'],
                    ['name' => (string) $this->labels()['title'], 'path' => '/articles'],
                ],
            ]),
        ]);
    }

    public function show(string $slug): Response
    {
        $post = Post::live()->with(['category', 'cover', 'seo', 'tags'])->where('slug', $slug)->firstOrFail();

        return Inertia::render('public/articles/Show', [
            // The body was sanitised when it was saved (Post::body), so the page may render it as HTML.
            'article' => $this->summary($post) + [
                'body' => (string) $post->body,
                'tags' => $post->tags->pluck('name')->all(),
            ],
            'related' => $this->related($post)->map(fn (Post $p) => $this->summary($p))->values()->all(),
            'labels' => $this->labels(),
            'seo' => PageSeo::for($post->seo, $post->title, [
                'path' => '/articles/'.$post->slug,
                'type' => 'article',
                'description' => $post->excerpt,
                'image' => $post->cover,
                'breadcrumbs' => [
                    ['name' => PageSeo::homeLabel(), 'path' => '/'],
                    ['name' => (string) $this->labels()['title'], 'path' => '/articles'],
                    ['name' => $post->title, 'path' => '/articles/'.$post->slug],
                ],
                'article' => ['headline' => $post->title, 'published_at' => $post->published_at, 'modified_at' => $post->updated_at],
            ]),
        ]);
    }

    /** Same category first, then articles sharing a tag, then the newest; never the article itself. */
    /** @return EloquentCollection<int, Post> */
    private function related(Post $post): EloquentCollection
    {
        $base = fn () => Post::live()->with(['category', 'cover'])->whereKeyNot($post->id)
            ->orderByDesc('published_at')->orderByDesc('id');

        $related = $post->category_id ? $base()->where('category_id', $post->category_id)->limit(self::RELATED)->get() : new EloquentCollection;

        if ($related->count() < self::RELATED && $post->tags->isNotEmpty()) {
            $related = $related->concat(
                $base()->whereNotIn('id', $related->modelKeys())
                    ->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $post->tags->modelKeys()))
                    ->limit(self::RELATED - $related->count())->get(),
            );
        }

        if ($related->count() < self::RELATED) {
            $related = $related->concat($base()->whereNotIn('id', $related->modelKeys())->limit(self::RELATED - $related->count())->get());
        }

        return $related;
    }

    /** @return array<string, string|null> */
    private function labels(): array
    {
        return [
            'title' => Setting::get('articles', 'title'),
            'empty' => Setting::get('articles', 'empty'),
            'read_more' => Setting::get('articles', 'read_more'),
            'back' => Setting::get('articles', 'back'),
            'all' => Setting::get('articles', 'all'),
            'related' => Setting::get('articles', 'related'),
            'previous' => Setting::get('articles', 'previous'),
            'next' => Setting::get('articles', 'next'),
            'categories_label' => Setting::get('articles', 'categories_label'),
            'pages_label' => Setting::get('articles', 'pages_label'),
        ];
    }

    /** @return array<string, mixed> */
    private function summary(Post $post): array
    {
        return [
            'slug' => $post->slug,
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'category' => $post->category?->name,
            'published_at' => $post->published_at?->setTimezone(config('site.timezone'))->toIso8601String(),
            'cover' => BlockContext::image($post->cover),
        ];
    }
}
