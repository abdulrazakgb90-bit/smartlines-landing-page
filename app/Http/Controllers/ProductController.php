<?php

namespace App\Http\Controllers;

use App\Blocks\BlockRegistry;
use App\Models\Page;
use App\Models\Product;
use App\Support\PageSeo;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /** The internal page of a product. A product with an external URL is linked to it elsewhere, but this page stays reachable. */
    public function show(BlockRegistry $blocks, string $slug): Response
    {
        $product = Product::with(['seo', 'image'])->visible()->where('slug', $slug)->firstOrFail();

        return Inertia::render('public/Product', [
            'product' => ['slug' => $product->slug, 'name' => $product->name, 'name_latin' => $product->name_latin],
            'blocks' => $blocks->hydrate($product->published_blocks),
            'seo' => PageSeo::for($product->seo, $product->name, [
                'path' => '/products/'.$product->slug,
                'description' => $product->card_summary ?: $product->list_summary,
                'image' => $product->image,
                'breadcrumbs' => [
                    ['name' => PageSeo::homeLabel(), 'path' => '/'],
                    ['name' => Page::where('slug', 'products')->value('title') ?? 'products', 'path' => '/products'],
                    ['name' => $product->name, 'path' => '/products/'.$product->slug],
                ],
            ]),
        ]);
    }
}
