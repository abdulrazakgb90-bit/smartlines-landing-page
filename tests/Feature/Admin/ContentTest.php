<?php

use App\Models\Client;
use App\Models\Media;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\Work;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->editor = User::factory()->editor()->create();
});

function productData(array $overrides = []): array
{
    return $overrides + ['slug' => 'smart-pay', 'name' => 'الدفع', 'name_latin' => 'Smart Pay', 'is_visible' => true];
}

it('creates a product at the end of the list', function () {
    Product::create(['slug' => 'a', 'name' => 'a', 'name_latin' => 'A', 'sort_order' => 4]);

    $this->actingAs($this->admin)->post('/admin/products', productData(['external_url' => 'https://example.com']))
        ->assertRedirect('/admin/products');

    $product = Product::where('slug', 'smart-pay')->first();
    expect($product->sort_order)->toBe(5)->and($product->external_url)->toBe('https://example.com');
});

it('validates products', function (array $overrides, string $field) {
    Product::create(['slug' => 'taken', 'name' => 't', 'name_latin' => 'T']);

    $this->actingAs($this->admin)->post('/admin/products', productData($overrides))->assertSessionHasErrors($field);
})->with([
    'bad slug' => [['slug' => 'Not A Slug'], 'slug'],
    'duplicate slug' => [['slug' => 'taken'], 'slug'],
    'javascript url' => [['external_url' => 'javascript:alert(1)'], 'external_url'],
    'bad glow' => [['glow' => 'red'], 'glow'],
    'icon with markup' => [['icon' => '"><script>alert(1)</script>'], 'icon'],
    'missing media' => [['image_id' => 999], 'image_id'],
    'no name' => [['name' => ''], 'name'],
]);

it('never changes a product slug after creation', function () {
    $product = Product::create(['slug' => 'keep', 'name' => 'x', 'name_latin' => 'X']);

    $this->actingAs($this->admin)->put("/admin/products/{$product->id}", productData(['slug' => 'changed', 'name' => 'جديد']))
        ->assertSessionHasErrors('slug');
    $this->actingAs($this->admin)->put("/admin/products/{$product->id}", ['name' => 'جديد', 'name_latin' => 'New', 'is_visible' => false])
        ->assertRedirect('/admin/products');

    expect($product->fresh())->slug->toBe('keep')->name->toBe('جديد')->is_visible->toBeFalse();
});

it('does not touch editor blocks when a product is saved', function () {
    $product = Product::create(['slug' => 'k', 'name' => 'x', 'name_latin' => 'X', 'draft_blocks' => [['id' => 1]], 'published_blocks' => [['id' => 2]]]);

    $this->actingAs($this->admin)->put("/admin/products/{$product->id}", ['name' => 'y', 'name_latin' => 'Y', 'is_visible' => true, 'draft_blocks' => [], 'published_blocks' => []]);

    expect($product->fresh())->draft_blocks->toBe([['id' => 1]])->published_blocks->toBe([['id' => 2]]);
});

it('deletes a product', function () {
    $product = Product::create(['slug' => 'k', 'name' => 'x', 'name_latin' => 'X']);

    $this->actingAs($this->admin)->delete("/admin/products/{$product->id}")->assertRedirect('/admin/products');

    expect(Product::count())->toBe(0);
});

it('saves a manual order and rejects unknown ids', function () {
    $a = Work::create(['title' => 'a', 'sort_order' => 1]);
    $b = Work::create(['title' => 'b', 'sort_order' => 2]);
    $c = Work::create(['title' => 'c', 'sort_order' => 3]);

    $this->actingAs($this->editor)->post('/admin/works/reorder', ['ids' => [$c->id, $a->id, $b->id]])->assertRedirect();

    expect(Work::ordered()->pluck('title')->all())->toBe(['c', 'a', 'b']);

    $this->actingAs($this->editor)->post('/admin/works/reorder', ['ids' => [$a->id, 999]])->assertSessionHasErrors('ids');
    $this->actingAs($this->editor)->post('/admin/works/reorder', ['ids' => [$a->id, $a->id]])->assertSessionHasErrors('ids.1');
});

it('creates services with cleaned bullets and a fixed set of art', function () {
    $this->actingAs($this->admin)->post('/admin/services', [
        'slug' => 'support', 'name' => 'الدعم', 'bullets' => ['نقطة', '  ', ' أخرى '], 'art' => 'shield', 'is_visible' => true,
    ])->assertRedirect('/admin/services');

    expect(Service::first()->bullets)->toBe(['نقطة', 'أخرى']);

    $this->actingAs($this->admin)->post('/admin/services', ['slug' => 'x', 'name' => 'x', 'art' => 'bogus', 'is_visible' => true])
        ->assertSessionHasErrors('art');
});

it('lets editors create, hide and delete works and clients', function () {
    $media = Media::create(['path' => 'a.webp', 'filename' => 'a', 'mime_type' => 'image/webp', 'alt' => 'x']);

    $this->actingAs($this->editor)->post('/admin/works', ['title' => 'مشروع', 'image_id' => $media->id, 'url' => 'https://example.com', 'is_visible' => true, 'is_placeholder' => true])
        ->assertRedirect('/admin/works');
    $this->actingAs($this->editor)->post('/admin/clients', ['name' => 'عميل', 'logo_id' => $media->id, 'is_visible' => false, 'is_placeholder' => false])
        ->assertRedirect('/admin/clients');

    $work = Work::first();
    $client = Client::first();
    expect($work->image_id)->toBe($media->id)->and($work->is_placeholder)->toBeTrue()
        ->and($client->logo_id)->toBe($media->id)->and($client->is_visible)->toBeFalse();

    $this->actingAs($this->editor)->delete("/admin/works/{$work->id}")->assertRedirect();
    $this->actingAs($this->editor)->delete("/admin/clients/{$client->id}")->assertRedirect();
    expect(Work::count() + Client::count())->toBe(0);
});

it('rejects non-http links on works and clients', function () {
    $this->actingAs($this->editor)->post('/admin/works', ['title' => 'x', 'url' => 'javascript:alert(1)', 'is_visible' => true, 'is_placeholder' => false])
        ->assertSessionHasErrors('url');
    $this->actingAs($this->editor)->post('/admin/clients', ['name' => 'x', 'url' => 'ftp://x.test', 'is_visible' => true, 'is_placeholder' => false])
        ->assertSessionHasErrors('url');
});
