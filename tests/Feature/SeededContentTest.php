<?php

use App\Models\Client;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Work;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('seeds every page of the reference, published, with blocks and SEO titles', function () {
    $slugs = ['index', 'products', 'services', 'works', 'about', 'contact', 'privacy', 'terms', 'usage', 'risk'];

    expect(Page::pluck('slug')->all())->toEqualCanonicalizing($slugs);

    foreach (Page::with('seo')->get() as $page) {
        expect($page->status->value)->toBe('published')
            ->and($page->published_blocks)->not->toBeEmpty()
            ->and($page->draft_blocks)->toBe($page->published_blocks)
            ->and($page->seo->title)->toEndWith('| سمارت لاينز');

        foreach ($page->published_blocks as $block) {
            expect($block)->toHaveKeys(['id', 'type', 'visible', 'options', 'data']);
        }
    }
});

it('puts the home page sections in the order of the PRD', function () {
    $types = collect(Page::where('slug', 'index')->first()->published_blocks)->pluck('type')->all();

    expect($types)->toBe(['hero', 'products_strip', 'stats', 'advantages', 'featured_products', 'values', 'clients']);
});

it('seeds the six products in order with their own pages and no external link', function () {
    $products = Product::ordered()->get();

    expect($products->pluck('slug')->all())->toBe(['store', 'booking', 'hr', 'docs', 'learn', 'sms'])
        ->and($products->pluck('name')->all())->toBe(['سمارت متجر', 'سمارت حجز', 'سمارت موارد', 'سمارت مراسلات', 'سمارت تعلّم', 'سمارت رسائل'])
        ->and($products->pluck('external_url')->filter())->toBeEmpty();

    foreach ($products as $product) {
        expect(collect($product->published_blocks)->pluck('type')->all())->toBe(['product_hero', 'product_reasons', 'product_features'])
            ->and($product->seo->title)->toContain($product->name);
    }
});

it('seeds the five services', function () {
    expect(Service::ordered()->pluck('slug')->all())->toBe(['apps', 'web', 'platforms', 'design', 'support']);
});

it('keeps works and clients as flagged placeholders without images', function () {
    expect(Work::count())->toBe(4)
        ->and(Work::where('is_placeholder', false)->count())->toBe(0)
        ->and(Work::whereNotNull('image_id')->count())->toBe(0)
        ->and(Client::count())->toBe(8)
        ->and(Client::where('is_placeholder', false)->count())->toBe(0)
        ->and(Client::whereNotNull('logo_id')->count())->toBe(0);
});

it('seeds the footer, navigation, contact and identity settings', function () {
    expect(Setting::get('contact', 'whatsapp_number'))->toBe('966500000000')
        ->and(Setting::get('contact', 'email'))->toBe('info@example.com')
        ->and(Setting::get('navigation', 'header'))->toHaveCount(5)
        ->and(Setting::get('navigation', 'legal'))->toHaveCount(4)
        ->and(Setting::get('social', 'items'))->toHaveCount(4)
        ->and(Setting::get('identity', 'gradient'))->toBe(['#07858C', '#5029B5', '#452A90', '#7A1790']);
});

it('is safe to seed twice', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Page::count())->toBe(10)->and(Product::count())->toBe(6)->and(Service::count())->toBe(5);
});

it('ships the logo files extracted from the reference', function () {
    foreach (['logo', 'logo-white', 'icon', 'icon-white'] as $name) {
        $svg = file_get_contents(public_path("images/brand/$name.svg"));

        expect($svg)->toStartWith('<?xml')->toContain('<svg')->not->toContain('<script');
    }
});
