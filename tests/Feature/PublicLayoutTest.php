<?php

use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

test('the home page renders the public layout with the shared site settings', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Page')
            ->where('site.brand.name', 'SmartLines')
            ->has('site.nav', 5)
            ->has('site.footer.legal', 4)
            ->where('site.whatsapp.number', '966500000000'));
});

test('the products item in the header is a direct link without a dropdown', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('site.nav.0.label', 'منتجاتنا')
        ->where('site.nav.0.href', '/products')
        ->missing('site.nav.0.children'));
});

test('public pages are rtl, dark by default and apply the saved theme before first paint', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('lang="ar"')
        ->toContain('dir="rtl"')
        ->toMatch('/<html[^>]*class="dark"/')
        ->toContain("localStorage.getItem('sl-theme')")
        ->toContain('class="font-sans sl-body"');
});

test('auth pages keep the starter appearance and do not use the public theme', function () {
    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)
        ->toContain('dir="rtl"')
        ->not->toContain('sl-theme')
        ->not->toContain('sl-body');
});
