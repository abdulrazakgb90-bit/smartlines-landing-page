<?php

namespace App\Http\Controllers;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Support\PageSeo;
use DateTimeInterface;
use Illuminate\Http\Response;

/** sitemap.xml: built from the database on each request, so it never lists a hidden or unpublished URL. */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [];
        $add = function (string $path, ?DateTimeInterface $modified = null) use (&$urls) {
            $urls[] = ['loc' => PageSeo::url($path), 'lastmod' => $modified?->format(DATE_ATOM)];
        };

        // The page `no_index` flag keeps a page out of the sitemap as well as out of search.
        Page::with('seo')->where('status', PageStatus::Published)->orderBy('id')->get()
            ->reject(fn (Page $p) => $p->seo?->no_index)
            ->each(fn (Page $p) => $add($p->slug === 'index' ? '/' : '/'.$p->slug, $p->updated_at));

        Product::with('seo')->visible()->ordered()->get()
            ->reject(fn (Product $p) => $p->seo?->no_index)
            ->each(fn (Product $p) => $add('/products/'.$p->slug, $p->updated_at));

        $add('/articles', Post::live()->latest('updated_at')->first()?->updated_at);

        Post::live()->with('seo')->orderByDesc('published_at')->get()
            ->reject(fn (Post $p) => $p->seo?->no_index)
            ->each(fn (Post $p) => $add('/articles/'.$p->slug, $p->updated_at));

        $block = (bool) Setting::get('seo', 'robots_block_all', false);

        return response(view('sitemap', ['urls' => $block ? [] : $urls]), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
