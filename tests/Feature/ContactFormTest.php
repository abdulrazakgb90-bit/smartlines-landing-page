<?php

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Notifications\NewLeadNotification;
use App\Rules\MobileNumber;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    RateLimiter::clear('contact');
    Notification::fake();
});

function validLead(array $overrides = []): array
{
    return $overrides + [
        'name' => 'عبدالله',
        'phone' => '0501234567',
        'email' => 'abdullah@example.com',
        'company' => 'شركة المثال',
        'interest' => 'store',
        'contact_method' => 'wa',
        'message' => 'أريد عرضًا تقديميًا للمنتج.',
        'privacy' => true,
        'website' => '',
    ];
}

it('saves a valid request as a new lead and queues the email notification', function () {
    $this->post('/contact', validLead())->assertSessionHasNoErrors()->assertRedirect();

    $lead = Lead::sole();
    expect($lead->status)->toBe(LeadStatus::New)
        ->and($lead->phone)->toBe('+966501234567')
        ->and($lead->interest)->toBe('store')
        ->and($lead->contact_method->value)->toBe('wa')
        ->and($lead->privacy_accepted_at)->not->toBeNull()
        ->and($lead->ip_address)->not->toBeNull();

    Notification::assertSentOnDemand(NewLeadNotification::class, function ($n, $channels, $notifiable) use ($lead) {
        return $notifiable->routes['mail'] === 'info@example.com' && $n->lead->is($lead);
    });
});

it('sends the notification through the queue', function () {
    expect(NewLeadNotification::class)->toImplement(ShouldQueue::class);
});

it('rejects an invalid request with Arabic messages and saves nothing', function () {
    $response = $this->from('/contact')->post('/contact', [
        'name' => '', 'phone' => '123', 'email' => 'not-an-email', 'company' => '', 'message' => '',
    ]);

    $response->assertSessionHasErrors(['name', 'phone', 'email', 'company', 'message', 'privacy']);
    expect(session('errors')->first('name'))->toBe('حقل الاسم مطلوب.')
        ->and(session('errors')->first('phone'))->toContain('رقم جوال صحيح')
        ->and(session('errors')->first('privacy'))->toContain('سياسة الخصوصية');
    expect(Lead::count())->toBe(0);
    Notification::assertNothingSent();
});

it('rejects an unknown product or service and an unknown contact method', function () {
    $this->post('/contact', validLead(['interest' => 'nope', 'contact_method' => 'pigeon']))
        ->assertSessionHasErrors(['interest', 'contact_method']);
});

it('accepts Saudi and international mobile formats and stores them normalised', function (string $input, string $stored) {
    $this->post('/contact', validLead(['phone' => $input]))->assertSessionHasNoErrors();

    expect(Lead::latest('id')->first()->phone)->toBe($stored);
})->with([
    ['0501234567', '+966501234567'],
    ['501234567', '+966501234567'],
    ['+966 50 123 4567', '+966501234567'],
    ['00966501234567', '+966501234567'],
    ['٠٥٠١٢٣٤٥٦٧', '+966501234567'],
    ['+971501234567', '+971501234567'],
    ['00447911123456', '+447911123456'],
]);

it('rejects numbers that are neither Saudi nor international mobile numbers', function (string $input) {
    $this->post('/contact', validLead(['phone' => $input]))->assertSessionHasErrors('phone');
})->with(['0112345678', '05012345', 'abc', '+0123456789', '966', '+96650123456789012']);

it('normalises numbers the same way the rule does', function () {
    expect(MobileNumber::normalize('(050) 123-4567'))->toBe('+966501234567');
});

it('pretends to succeed on a filled honeypot but stores and sends nothing', function () {
    $this->post('/contact', validLead(['website' => 'http://spam.example']))
        ->assertSessionHasNoErrors()->assertRedirect();

    expect(Lead::count())->toBe(0);
    Notification::assertNothingSent();
});

it('limits repeated submissions with a clear Arabic message', function () {
    $this->post('/contact', validLead())->assertSessionHasNoErrors();
    $this->post('/contact', validLead())->assertSessionHasNoErrors();

    $this->from('/contact')->post('/contact', validLead())
        ->assertSessionHasErrors(['form' => 'أرسلت عددًا كبيرًا من الطلبات خلال وقت قصير. حاول مرة أخرى بعد قليل.']);

    expect(Lead::count())->toBe(2);
});

it('counts invalid attempts toward the limit too', function () {
    $this->post('/contact', []);
    $this->post('/contact', []);

    $this->post('/contact', validLead())->assertSessionHasErrors('form');
    expect(Lead::count())->toBe(0);
});

it('shares the form copy, fields and product options with the contact page', function () {
    $this->get('/contact?about=hr')->assertInertia(fn ($page) => $page
        ->where('blocks.0.type', 'contact_form')
        ->where('blocks.0.data.success_message', 'تم استلام طلبك بنجاح، وسنتواصل معك في أقرب وقت.')
        ->has('blocks.0.items.products_and_services', 11));
});
