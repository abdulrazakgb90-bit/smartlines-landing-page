<?php

use App\Models\Client;
use App\Models\Media;
use App\Models\User;
use App\Support\MediaStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->editor = User::factory()->editor()->create();
});

function upload($test, UploadedFile $file, ?string $alt = 'وصف الصورة')
{
    return $test->actingAs($test->editor)->post('/admin/media', ['items' => [['file' => $file, 'alt' => $alt]]]);
}

it('converts an upload to WebP in several widths and stores the alt text', function () {
    upload($this, UploadedFile::fake()->image('Photo One.png', 2000, 1000))->assertRedirect();

    $media = Media::first();
    $widths = array_column($media->variants, 'width');

    expect($media->mime_type)->toBe('image/webp')
        ->and($media->alt)->toBe('وصف الصورة')
        ->and($media->filename)->toBe('Photo One.png')
        ->and($widths)->toBe([320, 640, 1024, 1600])
        ->and($media->width)->toBe(1600)
        ->and($media->height)->toBe(800)
        ->and($media->uploaded_by)->toBe($this->editor->id)
        // Random folder name, never the visitor's file name.
        ->and($media->path)->toMatch('#^media/\d{4}/\d{2}/[0-9a-f-]{36}/1600\.webp$#');

    foreach ($media->variants as $variant) {
        Storage::disk('public')->assertExists($variant['path']);
        expect(getimagesizefromstring(Storage::disk('public')->get($variant['path']))['mime'])->toBe('image/webp');
    }
});

it('never upscales a small image', function () {
    upload($this, UploadedFile::fake()->image('small.jpg', 500, 250))->assertRedirect();

    expect(array_column(Media::first()->variants, 'width'))->toBe([320, 500]);
});

it('requires alt text', function (?string $alt) {
    upload($this, UploadedFile::fake()->image('a.png', 100, 100), $alt)->assertSessionHasErrors('items.0.alt');

    expect(Media::count())->toBe(0);
})->with([[null], [''], [' ']]);

it('refuses files that are not JPG, PNG or WebP images', function (string $name, string $content, string $mime) {
    upload($this, UploadedFile::fake()->createWithContent($name, $content))->assertSessionHasErrors('items.0.file');

    expect(Media::count())->toBe(0);
})->with([
    'svg with script' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'image/svg+xml'],
    'php renamed to png' => ['shell.png', '<?php echo 1;', 'image/png'],
    'html renamed to jpg' => ['page.jpg', '<html><script>alert(1)</script></html>', 'image/jpeg'],
    'gif' => ['a.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 'image/gif'],
]);

it('refuses files over 5 MB', function () {
    upload($this, UploadedFile::fake()->image('big.jpg', 100, 100)->size(5 * 1024 + 1))->assertSessionHasErrors('items.0.file');

    expect(Media::count())->toBe(0);
});

it('refuses images with huge dimensions before decoding them', function () {
    $store = app(MediaStore::class);
    $file = UploadedFile::fake()->image('wide.png', MediaStore::MAX_SIDE + 1, 10);

    expect(fn () => $store->store($file, 'alt'))->toThrow(RuntimeException::class, 'too_large_dimensions');
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('updates alt text, and keeps it required', function () {
    upload($this, UploadedFile::fake()->image('a.png', 100, 100));
    $media = Media::first();

    $this->actingAs($this->editor)->patch("/admin/media/{$media->id}", ['alt' => 'وصف جديد'])->assertRedirect();
    $this->actingAs($this->editor)->patch("/admin/media/{$media->id}", ['alt' => ''])->assertSessionHasErrors('alt');

    expect($media->fresh()->alt)->toBe('وصف جديد');
});

it('deletes every file of an image that is not in use', function () {
    upload($this, UploadedFile::fake()->image('a.png', 1200, 600));
    $media = Media::first();

    $this->actingAs($this->editor)->delete("/admin/media/{$media->id}")->assertRedirect();

    expect(Media::count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('refuses to delete an image that a client still uses', function () {
    upload($this, UploadedFile::fake()->image('a.png', 100, 100));
    $media = Media::first();
    Client::create(['name' => 'عميل', 'logo_id' => $media->id]);

    $this->actingAs($this->editor)->delete("/admin/media/{$media->id}")->assertSessionHasErrors('media');

    expect(Media::count())->toBe(1);
});

it('lists media for the picker as JSON and searches the alt text', function () {
    upload($this, UploadedFile::fake()->image('a.png', 100, 100), 'شعار الشركة');
    upload($this, UploadedFile::fake()->image('b.png', 100, 100), 'صورة الفريق');

    $this->actingAs($this->editor)->getJson('/admin/media/picker?q=شعار')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.alt', 'شعار الشركة');
});
