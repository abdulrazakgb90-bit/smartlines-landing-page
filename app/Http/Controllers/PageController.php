<?php

namespace App\Http\Controllers;

use App\Blocks\BlockRegistry;
use App\Enums\PageStatus;
use App\Models\Page;
use App\Support\PageSeo;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every public page that is a list of blocks (home, products, services, works,
 * about, contact and the four legal pages). Visitors only ever get `published_blocks`.
 */
class PageController extends Controller
{
    public function show(BlockRegistry $blocks, string $slug = 'index'): Response
    {
        $page = Page::with('seo')
            ->where('slug', $slug)
            ->where('status', PageStatus::Published)
            ->firstOrFail();

        return Inertia::render('public/Page', [
            'page' => ['slug' => $page->slug, 'title' => $page->title],
            'blocks' => $blocks->hydrate($page->published_blocks),
            'seo' => PageSeo::for($page->seo, $page->title, [
                'path' => $page->slug === 'index' ? '/' : '/'.$page->slug,
                'breadcrumbs' => $page->slug === 'index' ? [] : [
                    ['name' => PageSeo::homeLabel(), 'path' => '/'],
                    ['name' => $page->title, 'path' => '/'.$page->slug],
                ],
            ]),
            // Only for signed-in people who may edit: the "تحرير الصفحة" button. Visitors get null.
            'editor' => Gate::allows('update', $page) ? ['url' => route('admin.pages.edit', $page, false), 'label' => __('admin.editor.edit_page')] : null,
        ]);
    }
}
