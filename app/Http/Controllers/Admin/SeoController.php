<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SeoMetaRequest;
use App\Http\Requests\Admin\SeoSettingsRequest;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Support\PageSeo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** The SEO section (PRD section 6): site defaults, analytics ID, robots, and the meta of every page, product and article. */
class SeoController extends AdminController
{
    /** The kinds of record that carry their own SEO meta, by the name used in the URL. */
    private const TYPES = ['page' => Page::class, 'product' => Product::class, 'post' => Post::class];

    public function index(): Response
    {
        $image = ($id = Setting::get('seo', 'default_og_image_id')) ? Media::find($id) : null;

        return Inertia::render('admin/seo/Index', [
            'settings' => [
                'default_description' => (string) Setting::get('seo', 'default_description', ''),
                'default_og_image' => MediaController::summary($image),
                'twitter_site' => (string) Setting::get('seo', 'twitter_site', ''),
                'analytics_id' => (string) Setting::get('seo', 'analytics_id', ''),
                'robots_block_all' => (bool) Setting::get('seo', 'robots_block_all', false),
                'robots_disallow' => implode("\n", (array) Setting::get('seo', 'robots_disallow', [])),
            ],
            'fallbackDescription' => Setting::get('footer', 'tagline'),
            'links' => ['sitemap' => PageSeo::url('/sitemap.xml'), 'robots' => PageSeo::url('/robots.txt')],
            'groups' => [
                'page' => Page::with('seo')->orderBy('id')->get()->map(fn (Page $m) => $this->row($m, $m->title))->all(),
                'product' => Product::with('seo')->ordered()->get()->map(fn (Product $m) => $this->row($m, $m->name))->all(),
                'post' => Post::with('seo')->latest('id')->limit(100)->get()->map(fn (Post $m) => $this->row($m, $m->title))->all(),
            ],
        ]);
    }

    public function update(SeoSettingsRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            Setting::put('seo', $key, $value);
        }

        $this->flash(__('admin.saved'));

        return back();
    }

    public function editMeta(string $type, int $id): Response
    {
        $model = $this->find($type, $id);
        $seo = $model->seo;

        return Inertia::render('admin/seo/Meta', [
            'type' => $type,
            'id' => $model->getKey(),
            'name' => $this->nameOf($model),
            'meta' => [
                'title' => $seo?->title ?? '',
                'description' => $seo?->description ?? '',
                'canonical_url' => $seo?->canonical_url ?? '',
                'no_index' => (bool) $seo?->no_index,
                'og_title' => $seo?->og_title ?? '',
                'og_description' => $seo?->og_description ?? '',
                'og_image' => MediaController::summary($seo?->ogImage),
            ],
        ]);
    }

    public function updateMeta(SeoMetaRequest $request, string $type, int $id): RedirectResponse
    {
        $this->find($type, $id)->seo()->updateOrCreate([], $request->validated());
        $this->flash(__('admin.saved'));

        return to_route('admin.seo.index');
    }

    private function find(string $type, int $id): Model
    {
        $class = self::TYPES[$type] ?? abort(404);

        return $class::with('seo')->findOrFail($id);
    }

    private function nameOf(Model $model): string
    {
        return (string) ($model->title ?? $model->name);
    }

    /** @return array<string, mixed> */
    private function row(Model $model, string $name): array
    {
        $seo = $model->seo;

        return [
            'id' => $model->getKey(),
            'name' => $name,
            'custom' => (bool) ($seo?->title || $seo?->description || $seo?->og_title || $seo?->og_description || $seo?->og_image_id || $seo?->canonical_url),
            'no_index' => (bool) $seo?->no_index,
        ];
    }
}
