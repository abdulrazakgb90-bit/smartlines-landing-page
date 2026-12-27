<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Support\SiteIcon;
use Illuminate\Support\Facades\Route;

// Public site (PRD section 4). Pages are lists of published blocks.
Route::get('/', [PageController::class, 'show'])->name('home');

foreach (['products', 'services', 'works', 'about', 'contact', 'privacy', 'terms', 'usage', 'risk'] as $slug) {
    Route::get("/{$slug}", [PageController::class, 'show'])->defaults('slug', $slug)->name("pages.{$slug}");
}

Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');

// Crawlers and old browsers ask for this fixed address; send them to the current site icon.
Route::get('/favicon.ico', fn () => redirect(SiteIcon::url(32)))->name('favicon');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');

// The starter kit's dashboard URL now lands on the admin home.
Route::redirect('dashboard', '/admin')->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/admin.php';

require __DIR__.'/settings.php';
