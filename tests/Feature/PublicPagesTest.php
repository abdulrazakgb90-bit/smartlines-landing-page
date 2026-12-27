<?php

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('serves every public page of the site map', function (string $path) {
    $this->get($path)->assertOk();
})->with(['/', '/products', '/products/store', '/services', '/works', '/articles', '/about', '/contact', '/privacy', '/terms', '/usage', '/risk']);

it('renders the home page blocks in the PRD order', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->component('public/Page')
        ->where('blocks.0.type', 'hero')
        ->where('blocks.1.type', 'products_strip')
        ->where('blocks.2.type', 'stats')
        ->where('blocks.3.type', 'advantages')
        ->where('blocks.4.type', 'featured_products')
        ->where('blocks.5.type', 'values')
        ->where('blocks.6.type', 'clients')
        ->where('seo.title', 'الرئيسية | سمارت لاينز'));
});

it('shows visitors only the published blocks, never the draft', function () {
    $page = Page::where('slug', 'index')->first();
    $draft = $page->draft_blocks;
    $draft[0]['data']['tagline'] = 'نص مسودة لم يُنشر';
    $page->update(['draft_blocks' => $draft]);

    $this->get('/')->assertInertia(fn (Assert $p) => $p
        ->where('blocks.0.data.tagline', 'نبتكر حلولًا يُعتمَد عليها'));

    $page->publish();

    $this->get('/')->assertInertia(fn (Assert $p) => $p->where('blocks.0.data.tagline', 'نص مسودة لم يُنشر'));
});

it('does not serve a page that is not published', function () {
    Page::where('slug', 'about')->update(['status' => PageStatus::Draft]);

    $this->get('/about')->assertNotFound();
});

it('links a product without an external url to its own page', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('blocks.1.items.0.href', '/products/store')
        ->where('blocks.1.items.0.external', false));
});

it('links a product with an external url to that url, in the strip, the carousel and the list', function () {
    Product::where('slug', 'store')->update(['external_url' => 'https://store.example.com']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('blocks.1.items.0.href', 'https://store.example.com')
        ->where('blocks.1.items.0.external', true)
        ->where('blocks.4.items.0.href', 'https://store.example.com')
        ->where('blocks.4.items.1.href', '/products/booking'));

    $this->get('/products')->assertInertia(fn (Assert $page) => $page
        ->where('blocks.1.items.0.external', true));
});

it('does not list or serve a hidden product', function () {
    Product::where('slug', 'sms')->update(['is_visible' => false]);

    $this->get('/products/sms')->assertNotFound();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('blocks.1.items', 5));
});

it('renders a product page from the product blocks', function () {
    $this->get('/products/hr')->assertInertia(fn (Assert $page) => $page
        ->component('public/Product')
        ->where('blocks.0.type', 'product_hero')
        ->where('seo.title', 'سمارت موارد | سمارت لاينز'));
});

it('drops a hidden block from the page', function () {
    $page = Page::where('slug', 'index')->first();
    $blocks = $page->published_blocks;
    $blocks[5]['visible'] = false;
    $page->update(['published_blocks' => $blocks]);

    $this->get('/')->assertInertia(fn (Assert $p) => $p->has('blocks', 6)->where('blocks.5.type', 'clients'));
});
