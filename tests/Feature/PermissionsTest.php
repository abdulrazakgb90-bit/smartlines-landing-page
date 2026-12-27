<?php

use App\Models\Category;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * PRD section 3: guests browse only; editors manage pages, posts, media, works and
 * clients; admins manage everything (users, settings, identity, SEO, leads).
 */
function modelFor(string $class): Model
{
    return match ($class) {
        Page::class => Page::create(['slug' => 'p', 'title' => 'p']),
        Product::class => Product::create(['slug' => 'p', 'name' => 'p', 'name_latin' => 'P']),
        Service::class => Service::create(['slug' => 's', 'name' => 's']),
        Work::class => Work::create(['title' => 'w']),
        Client::class => Client::create(['name' => 'c']),
        Post::class => Post::create(['title' => 't', 'slug' => 't']),
        Category::class => Category::create(['name' => 'c', 'slug' => 'c']),
        Tag::class => Tag::create(['name' => 't', 'slug' => 't']),
        Media::class => Media::create(['path' => 'a.png', 'filename' => 'a.png', 'mime_type' => 'image/png']),
        Lead::class => Lead::create(['name' => 'n', 'phone' => '1', 'email' => 'a@b.test', 'company' => 'c', 'message' => 'm']),
        Setting::class => Setting::create(['group' => 'g', 'key' => 'k', 'value' => 1]),
        Redirect::class => Redirect::create(['from_path' => '/a', 'to_path' => '/b']),
        SeoMeta::class => Page::create(['slug' => 'q', 'title' => 'q'])->seo()->create([]),
        User::class => User::factory()->create(),
    };
}

$editorResources = [Work::class, Client::class, Post::class, Category::class, Tag::class, Media::class];
$adminResources = [Product::class, Service::class, Setting::class, Redirect::class, SeoMeta::class, User::class];

it('lets editors and admins manage day-to-day content, and nobody else', function (string $class, string $ability) {
    $model = modelFor($class);
    $args = in_array($ability, ['viewAny', 'create']) ? $class : $model;

    expect(Gate::forUser(User::factory()->admin()->create())->allows($ability, $args))->toBeTrue()
        ->and(Gate::forUser(User::factory()->editor()->create())->allows($ability, $args))->toBeTrue()
        ->and(Gate::forUser(null)->allows($ability, $args))->toBeFalse();
})->with($editorResources)->with(['viewAny', 'view', 'create', 'update', 'delete']);

it('keeps admin-only resources away from editors and guests', function (string $class, string $ability) {
    $model = modelFor($class);
    $args = in_array($ability, ['viewAny', 'create']) ? $class : $model;

    expect(Gate::forUser(User::factory()->admin()->create())->allows($ability, $args))->toBeTrue()
        ->and(Gate::forUser(User::factory()->editor()->create())->allows($ability, $args))->toBeFalse()
        ->and(Gate::forUser(null)->allows($ability, $args))->toBeFalse();
})->with($adminResources)->with(['viewAny', 'view', 'create', 'update'])->skip(fn () => false);

it('keeps deleting admin-only resources away from editors and guests', function (string $class) {
    $admin = User::factory()->admin()->create();
    $model = modelFor($class);

    // Another admin: an admin may not delete their own account, but may delete anything else.
    expect(Gate::forUser($admin)->allows('delete', $model))->toBeTrue()
        ->and(Gate::forUser(User::factory()->editor()->create())->allows('delete', $model))->toBeFalse()
        ->and(Gate::forUser(null)->allows('delete', $model))->toBeFalse();
})->with($adminResources);

it('limits leads to admins and never lets one be created from the admin', function () {
    $lead = modelFor(Lead::class);
    $admin = User::factory()->admin()->create();
    $editor = User::factory()->editor()->create();

    foreach (['viewAny', 'view', 'update', 'delete', 'addNote'] as $ability) {
        $args = $ability === 'viewAny' ? Lead::class : $lead;

        expect(Gate::forUser($admin)->allows($ability, $args))->toBeTrue("admin $ability")
            ->and(Gate::forUser($editor)->allows($ability, $args))->toBeFalse("editor $ability")
            ->and(Gate::forUser(null)->allows($ability, $args))->toBeFalse("guest $ability");
    }

    expect(Gate::forUser($admin)->allows('export', Lead::class))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('export', Lead::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', Lead::class))->toBeFalse();
});

it('lets editors edit, publish and restore pages, but only admins create or delete them', function () {
    $page = modelFor(Page::class);
    $admin = User::factory()->admin()->create();
    $editor = User::factory()->editor()->create();

    foreach (['viewAny' => Page::class, 'view' => $page, 'update' => $page, 'publish' => $page, 'restoreRevision' => $page] as $ability => $arg) {
        expect(Gate::forUser($editor)->allows($ability, $arg))->toBeTrue("editor $ability")
            ->and(Gate::forUser($admin)->allows($ability, $arg))->toBeTrue("admin $ability")
            ->and(Gate::forUser(null)->allows($ability, $arg))->toBeFalse("guest $ability");
    }

    expect(Gate::forUser($editor)->allows('create', Page::class))->toBeFalse()
        ->and(Gate::forUser($editor)->allows('delete', $page))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', Page::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $page))->toBeTrue();
});

it('does not let an admin delete their own account', function () {
    $admin = User::factory()->admin()->create();

    expect(Gate::forUser($admin)->allows('delete', $admin))->toBeFalse();
});

it('keeps settings, identity and SEO for admins', function (string $gate) {
    expect(Gate::forUser(User::factory()->admin()->create())->allows($gate))->toBeTrue()
        ->and(Gate::forUser(User::factory()->editor()->create())->allows($gate))->toBeFalse()
        ->and(Gate::forUser(null)->allows($gate))->toBeFalse();
})->with(['manage-settings', 'manage-identity', 'manage-seo']);

it('defaults new users to editor and knows who is an admin', function () {
    $user = User::factory()->create();

    expect($user->fresh()->role->value)->toBe('editor')
        ->and($user->isAdmin())->toBeFalse()
        ->and(User::factory()->admin()->create()->isAdmin())->toBeTrue();
});
