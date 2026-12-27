<?php

use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewLeadNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

function contactPayload(array $overrides = []): array
{
    return $overrides + [
        'whatsapp_number' => '+966 55 123 4567',
        'whatsapp_message' => 'مرحبا، أريد الاستفسار',
        'whatsapp_label' => 'راسلنا على واتساب',
        'email' => 'hello@smartlines.test',
        'recipient_email' => 'leads@smartlines.test',
        'address' => ['الرياض', 'حي العليا'],
        'socials' => ['youtube' => 'https://youtube.com/@smartlines', 'linkedin' => '', 'instagram' => '', 'x' => ''],
    ];
}

it('shows the current contact details on the settings screen', function () {
    $this->actingAs($this->admin)->get('/admin/settings')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('contact.whatsapp_number', '966500000000')
        ->where('contact.email', 'info@example.com')
        ->has('contact.socials', 4));
});

it('changes the WhatsApp number and every contact detail, and the public site follows', function (string $typed) {
    $this->actingAs($this->admin)->put('/admin/settings/contact', contactPayload(['whatsapp_number' => $typed]))
        ->assertRedirect()->assertSessionHasNoErrors();

    expect(Setting::get('contact', 'whatsapp_number'))->toBe('966551234567')
        ->and(Setting::get('contact', 'email'))->toBe('hello@smartlines.test')
        ->and(Setting::get('contact', 'address'))->toBe(['الرياض', 'حي العليا']);

    auth()->logout();
    $this->get('/')->assertInertia(fn (Assert $p) => $p
        ->where('site.whatsapp.number', '966551234567')
        ->where('site.whatsapp.label', 'راسلنا على واتساب')
        ->where('site.footer.email', 'hello@smartlines.test')
        ->where('site.footer.address', ['الرياض', 'حي العليا']));
})->with([
    'with plus and spaces' => '+966 55 123 4567',
    'local 05 form' => '0551234567',
    'arabic digits' => '٠٥٥١٢٣٤٥٦٧',
    '00 prefix' => '00966551234567',
    'plain digits' => '966551234567',
]);

it('keeps another country number', function () {
    $this->actingAs($this->admin)->put('/admin/settings/contact', contactPayload(['whatsapp_number' => '+971 50 123 4567']))->assertSessionHasNoErrors();

    expect(Setting::get('contact', 'whatsapp_number'))->toBe('971501234567');
});

it('rejects a bad number or email and changes nothing', function (array $bad, string $field) {
    $this->actingAs($this->admin)->put('/admin/settings/contact', contactPayload($bad))->assertSessionHasErrors($field);

    expect(Setting::get('contact', 'whatsapp_number'))->toBe('966500000000')
        ->and(Setting::get('contact', 'email'))->toBe('info@example.com');
})->with([
    'letters' => [['whatsapp_number' => 'abc'], 'whatsapp_number'],
    'too short' => [['whatsapp_number' => '12345'], 'whatsapp_number'],
    'empty' => [['whatsapp_number' => ''], 'whatsapp_number'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'bad recipient' => [['recipient_email' => 'nope'], 'recipient_email'],
    'no address' => [['address' => ['', ' ']], 'address'],
    'javascript link' => [['socials' => ['youtube' => 'javascript:alert(1)']], 'socials.youtube'],
    'unknown network' => [['socials' => ['myspace' => 'https://x.test']], 'socials.myspace'],
]);

it('strips tags from the texts and saves social links, empty ones become hidden', function () {
    $this->actingAs($this->admin)->put('/admin/settings/contact', contactPayload([
        'whatsapp_message' => 'hi <script>alert(1)</script><b>there</b>',
        'address' => ['<img src=x onerror=1>الرياض'],
    ]))->assertSessionHasNoErrors();

    expect(Setting::get('contact', 'whatsapp_message'))->not->toContain('<')
        ->and(Setting::get('contact', 'address'))->toBe(['الرياض']);

    $items = collect(Setting::get('social', 'items'))->keyBy('icon');
    expect($items['youtube']['url'])->toBe('https://youtube.com/@smartlines')->and($items['linkedin']['url'])->toBeNull()
        ->and($items['youtube']['label'])->not->toBeEmpty();
});

it('sends new-lead emails to the new recipient, and to nobody when it is cleared', function () {
    Notification::fake();
    $this->actingAs($this->admin)->put('/admin/settings/contact', contactPayload(['recipient_email' => 'new@smartlines.test']));
    auth()->logout();

    $lead = ['name' => 'سارة أحمد', 'phone' => '0501234567', 'email' => 'a@b.test', 'company' => 'شركة', 'message' => 'أريد عرض سعر', 'privacy' => true];
    $this->post('/contact', $lead);
    Notification::assertSentOnDemand(NewLeadNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'new@smartlines.test');

    $this->actingAs($this->admin)->put('/admin/settings/contact', contactPayload(['recipient_email' => '']));
    expect(Setting::get('contact', 'recipient_email'))->toBeNull();
});

it('is for admins only', function () {
    $editor = User::factory()->editor()->create();

    $this->actingAs($editor)->put('/admin/settings/contact', contactPayload())->assertForbidden();
    expect(Setting::get('contact', 'whatsapp_number'))->toBe('966500000000');

    auth()->logout();
    $this->put('/admin/settings/contact', contactPayload())->assertRedirect(route('login'));
});
