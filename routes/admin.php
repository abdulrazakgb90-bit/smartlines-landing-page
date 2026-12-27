<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageEditorController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkController;
use App\Models\Category;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel (PRD section 6)
|--------------------------------------------------------------------------
| Every route carries a policy or gate through `->can(...)`, so typing a URL by hand
| gets a 403 for anyone not allowed. tests/Feature/Admin/RoutePoliciesTest.php fails
| if a route is added here without one.
*/
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', HomeController::class)->name('home')->can('access-admin');

    Route::prefix('leads')->name('leads.')->group(function () {
        Route::get('/', [LeadController::class, 'index'])->name('index')->can('viewAny', Lead::class);
        Route::get('export', [LeadController::class, 'export'])->name('export')->can('export', Lead::class);
        Route::get('{lead}', [LeadController::class, 'show'])->name('show')->can('view', 'lead');
        Route::patch('{lead}/status', [LeadController::class, 'status'])->name('status')->can('update', 'lead');
        Route::post('{lead}/notes', [LeadController::class, 'note'])->name('notes.store')->can('addNote', 'lead');
    });

    // Products and services: admins only. Works and clients: editors too (see the policies).
    $crud = function (string $uri, string $param, string $controller, string $model) {
        Route::prefix($uri)->name("{$uri}.")->group(function () use ($param, $controller, $model) {
            Route::get('/', [$controller, 'index'])->name('index')->can('viewAny', $model);
            Route::get('create', [$controller, 'create'])->name('create')->can('create', $model);
            Route::post('/', [$controller, 'store'])->name('store')->can('create', $model);
            Route::post('reorder', [$controller, 'reorder'])->name('reorder')->can('reorder', $model);
            Route::get("{{$param}}/edit", [$controller, 'edit'])->name('edit')->can('update', $param);
            Route::put("{{$param}}", [$controller, 'update'])->name('update')->can('update', $param);
            Route::delete("{{$param}}", [$controller, 'destroy'])->name('destroy')->can('delete', $param);
        });
    };

    $crud('products', 'product', ProductController::class, Product::class);
    $crud('services', 'service', ServiceController::class, Service::class);
    $crud('works', 'work', WorkController::class, Work::class);
    $crud('clients', 'client', ClientController::class, Client::class);

    Route::prefix('posts')->name('posts.')->group(function () {
        Route::get('/', [PostController::class, 'index'])->name('index')->can('viewAny', Post::class);
        Route::get('create', [PostController::class, 'create'])->name('create')->can('create', Post::class);
        Route::post('/', [PostController::class, 'store'])->name('store')->can('create', Post::class);
        Route::get('{post}/edit', [PostController::class, 'edit'])->name('edit')->can('update', 'post');
        Route::put('{post}', [PostController::class, 'update'])->name('update')->can('update', 'post');
        Route::delete('{post}', [PostController::class, 'destroy'])->name('destroy')->can('delete', 'post');
    });

    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index')->can('viewAny', Category::class);
        Route::post('/', [CategoryController::class, 'store'])->name('store')->can('create', Category::class);
        Route::put('{category}', [CategoryController::class, 'update'])->name('update')->can('update', 'category');
        Route::delete('{category}', [CategoryController::class, 'destroy'])->name('destroy')->can('delete', 'category');
    });

    // Visual editor backend (PRD section 7). Every write carries the `version` the editor loaded.
    Route::get('pages', [PageEditorController::class, 'index'])->name('pages.index')->can('viewAny', Page::class);

    Route::prefix('pages/{page}')->name('pages.')->scopeBindings()->group(function () {
        Route::get('edit', [PageEditorController::class, 'edit'])->name('edit')->can('update', 'page');
        Route::get('canvas', [PageEditorController::class, 'canvas'])->name('canvas')->can('update', 'page');
        Route::get('draft', [PageEditorController::class, 'show'])->name('draft')->can('update', 'page');
        Route::put('draft', [PageEditorController::class, 'save'])->name('draft.save')->can('update', 'page');
        Route::post('publish', [PageEditorController::class, 'publish'])->name('publish')->can('publish', 'page');
        Route::get('revisions', [PageEditorController::class, 'revisions'])->name('revisions')->can('view', 'page');
        Route::post('revisions/{revision}/restore', [PageEditorController::class, 'restore'])->name('revisions.restore')->can('restoreRevision', 'page');
        Route::get('preview', [PageEditorController::class, 'preview'])->name('preview')->can('view', 'page');
    });

    Route::prefix('media')->name('media.')->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index')->can('viewAny', Media::class);
        Route::get('picker', [MediaController::class, 'picker'])->name('picker')->can('viewAny', Media::class);
        Route::post('/', [MediaController::class, 'store'])->name('store')->can('create', Media::class);
        Route::patch('{media}', [MediaController::class, 'update'])->name('update')->can('update', 'media');
        Route::delete('{media}', [MediaController::class, 'destroy'])->name('destroy')->can('delete', 'media');
    });

    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index')->can('viewAny', User::class);
        Route::get('create', [UserController::class, 'create'])->name('create')->can('create', User::class);
        Route::post('/', [UserController::class, 'store'])->name('store')->can('create', User::class);
        Route::get('{user}/edit', [UserController::class, 'edit'])->name('edit')->can('update', 'user');
        Route::put('{user}', [UserController::class, 'update'])->name('update')->can('update', 'user');
        Route::delete('{user}', [UserController::class, 'destroy'])->name('destroy')->can('delete', 'user');
    });

    Route::prefix('seo')->name('seo.')->group(function () {
        Route::get('/', [SeoController::class, 'index'])->name('index')->can('manage-seo');
        Route::put('/', [SeoController::class, 'update'])->name('update')->can('manage-seo');
        Route::get('meta/{type}/{id}', [SeoController::class, 'editMeta'])->whereNumber('id')->name('meta.edit')->can('manage-seo');
        Route::put('meta/{type}/{id}', [SeoController::class, 'updateMeta'])->whereNumber('id')->name('meta.update')->can('manage-seo');
    });

    Route::prefix('redirects')->name('redirects.')->group(function () {
        Route::get('/', [RedirectController::class, 'index'])->name('index')->can('viewAny', Redirect::class);
        Route::post('/', [RedirectController::class, 'store'])->name('store')->can('create', Redirect::class);
        Route::put('{redirect}', [RedirectController::class, 'update'])->name('update')->can('update', 'redirect');
        Route::delete('{redirect}', [RedirectController::class, 'destroy'])->name('destroy')->can('delete', 'redirect');
    });

    Route::get('settings', SettingsController::class)->name('settings')->can('manage-settings');
    Route::put('settings/contact', [SettingsController::class, 'updateContact'])->name('settings.contact.update')->can('manage-settings');
    Route::post('settings/icon', [SettingsController::class, 'updateIcon'])->name('settings.icon.update')->can('manage-identity');
    Route::delete('settings/icon', [SettingsController::class, 'destroyIcon'])->name('settings.icon.destroy')->can('manage-identity');
});
