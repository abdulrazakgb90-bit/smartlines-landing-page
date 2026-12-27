<?php

use App\Models\Setting;
use App\Models\User;
use App\Support\SiteIcon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->admin()->create();
});

function uploadIcon($test, UploadedFile $file, ?User $as = null)
{
    return $test->actingAs($as ?? $test->admin)->post('/admin/settings/icon', ['icon' => $file]);
}

it('shows the SmartLines icon by default, in the page head and the shared props', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')->assertOk()
        ->assertSee('href="/icons/default-32.png"', false)
        ->assertSee('rel="apple-touch-icon" href="/icons/default-180.png"', false)
        ->assertDontSee('/favicon.svg');

    $this->actingAs($this->admin)->get('/admin/settings')
        ->assertInertia(fn (Assert $p) => $p->where('siteIcon', '/icons/default-192.png')->where('icon.custom', false));
});

it('ships real default icon files and no Laravel ones', function () {
    foreach (SiteIcon::SIZES as $size) {
        expect(public_path("icons/default-{$size}.png"))->toBeFile()
            ->and(getimagesize(public_path("icons/default-{$size}.png"))[0])->toBe($size);
    }

    expect(public_path('favicon.svg'))->not->toBeFile()->and(public_path('apple-touch-icon.png'))->not->toBeFile();
});

it('turns an uploaded picture into square PNG icons and uses it everywhere', function () {
    uploadIcon($this, UploadedFile::fake()->image('logo.jpg', 600, 300))->assertRedirect()->assertSessionHasNoErrors();

    $urls = SiteIcon::urls();
    expect(SiteIcon::isCustom())->toBeTrue();

    foreach (SiteIcon::SIZES as $size) {
        $path = str_replace('/storage/', '', $urls[$size]);
        Storage::disk('public')->assertExists($path);
        $info = getimagesizefromstring(Storage::disk('public')->get($path));
        expect([$info[0], $info[1], $info['mime']])->toBe([$size, $size, 'image/png']);
    }

    $this->seed(DatabaseSeeder::class);
    Setting::put('identity', 'site_icon', Setting::get('identity', 'site_icon')); // the seeder must not have reset it
    $this->get('/')->assertSee($urls[32], false)->assertSee($urls[180], false)->assertDontSee('/icons/default-32.png');
    $this->actingAs($this->admin)->get('/admin/settings')->assertInertia(fn (Assert $p) => $p->where('siteIcon', $urls[192])->where('icon.custom', true));
    $this->get('/favicon.ico')->assertRedirect($urls[32]);
});

it('replaces the old files when a new icon is uploaded and when it is removed', function () {
    uploadIcon($this, UploadedFile::fake()->image('a.png', 300, 300));
    $first = SiteIcon::urls()[32];

    uploadIcon($this, UploadedFile::fake()->image('b.png', 300, 300));
    $second = SiteIcon::urls()[32];

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing(str_replace('/storage/', '', $first));
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $second));

    $this->actingAs($this->admin)->delete('/admin/settings/icon')->assertRedirect();

    expect(SiteIcon::isCustom())->toBeFalse()->and(SiteIcon::url(32))->toBe('/icons/default-32.png');
    Storage::disk('public')->assertMissing(str_replace('/storage/', '', $second));
    $this->get('/favicon.ico')->assertRedirect('/icons/default-32.png');
});

it('rejects files that are not usable as an icon', function (UploadedFile $file, string $field) {
    uploadIcon($this, $file)->assertSessionHasErrors($field);

    expect(SiteIcon::isCustom())->toBeFalse();
})->with([
    'text file' => [fn () => UploadedFile::fake()->createWithContent('x.png', 'not an image'), 'icon'],
    'svg' => [fn () => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), 'icon'],
    'php disguised as png' => [fn () => UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;'), 'icon'],
    'gif' => [fn () => UploadedFile::fake()->image('x.gif', 300, 300), 'icon'],
    'too small' => [fn () => UploadedFile::fake()->image('x.png', 64, 64), 'icon'],
    'too heavy' => [fn () => UploadedFile::fake()->image('x.png', 300, 300)->size(3000), 'icon'],
]);

it('keeps the icon admin-only, and guests out', function () {
    $editor = User::factory()->editor()->create();

    uploadIcon($this, UploadedFile::fake()->image('a.png', 300, 300), $editor)->assertForbidden();
    $this->actingAs($editor)->delete('/admin/settings/icon')->assertForbidden();
    auth()->logout();
    $this->post('/admin/settings/icon', [])->assertRedirect(route('login'));
    expect(SiteIcon::isCustom())->toBeFalse();
});

it('ignores a tampered setting that points outside the icon folder', function () {
    Setting::put('identity', 'site_icon', ['dir' => '../../.env']);

    expect(SiteIcon::isCustom())->toBeFalse()->and(SiteIcon::url(32))->toBe('/icons/default-32.png');
});
