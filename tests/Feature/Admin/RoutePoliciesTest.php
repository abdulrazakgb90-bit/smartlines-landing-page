<?php

use App\Models\Client;
use App\Models\Lead;
use App\Models\Media;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\Work;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;

/** @return array<int, LaravelRoute> */
function adminRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (LaravelRoute $r) => str_starts_with($r->getName() ?? '', 'admin.'))
        ->values()->all();
}

it('puts a policy or gate on every admin route', function () {
    expect(adminRoutes())->not->toBeEmpty();

    foreach (adminRoutes() as $route) {
        $middleware = $route->gatherMiddleware();

        expect(collect($middleware)->contains(fn ($m) => is_string($m) && str_starts_with($m, 'can:')))
            ->toBeTrue("{$route->getName()} has no can: middleware")
            ->and($middleware)->toContain('auth');
    }
});

it('sends guests to the login page for every admin route', function () {
    foreach (adminRoutes() as $route) {
        if (! in_array('GET', $route->methods(), true) || str_contains($route->uri(), '{')) {
            continue;
        }

        $this->get('/'.$route->uri())->assertRedirect(route('login'));
    }
});

/** The done-criterion: an editor cannot open leads, users or settings, even by typing the URL. */
it('blocks editors from leads, users and settings by URL', function (string $method, string $uri) {
    $editor = User::factory()->editor()->create();
    $lead = Lead::create(['name' => 'n', 'phone' => '1', 'email' => 'a@b.test', 'company' => 'c', 'message' => 'm']);
    $other = User::factory()->create();
    $uri = str_replace(['{lead}', '{user}'], [$lead->id, $other->id], $uri);

    $this->actingAs($editor)->call($method, $uri)->assertForbidden();
})->with([
    ['GET', '/admin/leads'],
    ['GET', '/admin/leads/export'],
    ['GET', '/admin/leads/{lead}'],
    ['PATCH', '/admin/leads/{lead}/status'],
    ['POST', '/admin/leads/{lead}/notes'],
    ['GET', '/admin/users'],
    ['GET', '/admin/users/create'],
    ['POST', '/admin/users'],
    ['GET', '/admin/users/{user}/edit'],
    ['PUT', '/admin/users/{user}'],
    ['DELETE', '/admin/users/{user}'],
    ['GET', '/admin/settings'],
]);

it('blocks editors from products and services, but lets them into works, clients and media', function () {
    $editor = User::factory()->editor()->create();

    foreach (['/admin/products', '/admin/products/create', '/admin/services', '/admin/services/create'] as $uri) {
        $this->actingAs($editor)->get($uri)->assertForbidden();
    }

    foreach (['/admin', '/admin/works', '/admin/works/create', '/admin/clients', '/admin/clients/create', '/admin/media'] as $uri) {
        $this->actingAs($editor)->get($uri)->assertOk();
    }
});

it('lets admins open every listing', function () {
    $admin = User::factory()->admin()->create();

    foreach (['/admin', '/admin/leads', '/admin/products', '/admin/services', '/admin/works', '/admin/clients', '/admin/media', '/admin/users', '/admin/settings'] as $uri) {
        $this->actingAs($admin)->get($uri)->assertOk();
    }
});

it('does not send lead data to an editor on the admin home', function () {
    Lead::create(['name' => 'Secret Person', 'phone' => '1', 'email' => 'a@b.test', 'company' => 'c', 'message' => 'm']);

    $this->actingAs(User::factory()->editor()->create())->get('/admin')
        ->assertOk()
        ->assertDontSee('Secret Person')
        ->assertInertia(fn ($page) => $page->where('newLeads', null)->where('latestLeads', null));
});

it('keeps the content routes protected from a user with no role access', function () {
    // Models exist just so route model binding resolves before the policy runs.
    Product::create(['slug' => 'p', 'name' => 'p', 'name_latin' => 'P']);
    Service::create(['slug' => 's', 'name' => 's']);
    Work::create(['title' => 'w']);
    Client::create(['name' => 'c']);
    Media::create(['path' => 'a.webp', 'filename' => 'a', 'mime_type' => 'image/webp']);

    $editor = User::factory()->editor()->create();

    $this->actingAs($editor)->delete('/admin/products/1')->assertForbidden();
    $this->actingAs($editor)->put('/admin/services/1', [])->assertForbidden();
    $this->actingAs($editor)->post('/admin/products/reorder', ['ids' => [1]])->assertForbidden();
    $this->assertDatabaseCount('products', 1);
});
