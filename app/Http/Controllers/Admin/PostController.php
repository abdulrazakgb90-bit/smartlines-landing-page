<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Requests\Admin\PostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends AdminController
{
    public function index(Request $request): Response
    {
        $status = PostStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));

        $query = Post::query()->with(['category', 'author'])->latest('id');

        // "Scheduled" means still waiting; once its time passes a post counts as published.
        match ($status) {
            PostStatus::Draft => $query->where('status', PostStatus::Draft),
            PostStatus::Scheduled => $query->where('status', PostStatus::Scheduled)->where('published_at', '>', now()),
            PostStatus::Published => $query->live(),
            default => null,
        };

        if ($search !== '') {
            $query->where('title', 'like', '%'.addcslashes($search, '%_\\').'%');
        }

        return Inertia::render('admin/posts/Index', [
            'posts' => $this->paginated($query->paginate(15)->withQueryString(), fn (Post $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'status' => $p->effectiveStatus()->value,
                'published_at' => $p->published_at?->toIso8601String(),
                'category' => $p->category?->name,
                'author' => $p->author?->name,
            ]),
            'filters' => ['status' => $status?->value ?? '', 'q' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/posts/Form', ['post' => null, ...$this->formOptions()]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $post = new Post;
        $this->fill($post, $request);
        $post->author_id = $request->user()->id;
        $post->save();
        $this->syncTags($post, $request->validated('tags'));

        $this->flash(__('admin.saved'));

        return to_route('admin.posts.edit', $post);
    }

    public function edit(Post $post): Response
    {
        $post->load(['cover', 'tags']);

        return Inertia::render('admin/posts/Form', [
            'post' => [
                ...$post->only(['id', 'title', 'slug', 'excerpt', 'body', 'category_id']),
                'status' => $post->status->value,
                'published_at' => $post->published_at?->setTimezone(config('site.timezone'))->format('Y-m-d\TH:i'),
                'is_live' => $post->isLive(),
                'cover' => MediaController::summary($post->cover),
                'tags' => $post->tags->pluck('name')->values(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $this->fill($post, $request);
        $post->save();
        $this->syncTags($post, $request->validated('tags'));

        $this->flash(__('admin.saved'));

        return to_route('admin.posts.edit', $post);
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();
        $this->flash(__('admin.deleted'));

        return to_route('admin.posts.index');
    }

    /**
     * Status rules: a draft has no public date; "published" keeps the date it first went live
     * (or now); "scheduled" waits for the Riyadh time the editor chose.
     */
    private function fill(Post $post, PostRequest $request): void
    {
        $data = $request->validated();
        $status = PostStatus::from($data['status']);

        $publishedAt = match ($status) {
            PostStatus::Draft => null,
            PostStatus::Scheduled => $request->publishAt(),
            PostStatus::Published => $request->publishAt() ?? ($post->isLive() ? $post->published_at : now()),
        };

        $post->fill([
            'title' => $data['title'],
            'slug' => $data['slug'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'] ?? null, // The model sanitises it.
            'category_id' => $data['category_id'] ?? null,
            'cover_id' => $data['cover_id'] ?? null,
            'status' => $status,
            'published_at' => $publishedAt,
        ]);
    }

    /** @param  array<int, string>  $names */
    private function syncTags(Post $post, array $names): void
    {
        $ids = collect($names)->map(function (string $name) {
            $slug = Slug::make($name) ?: Str::lower($name);

            return Tag::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
        })->unique()->values()->all();

        $post->tags()->sync($ids);
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'tagSuggestions' => Tag::orderBy('name')->pluck('name'),
            'timezone' => config('site.timezone'),
        ];
    }
}
