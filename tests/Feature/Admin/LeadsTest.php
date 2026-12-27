<?php

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Support\LeadCsv;

function makeLead(array $overrides = []): Lead
{
    return Lead::create($overrides + ['name' => 'عميل', 'phone' => '0501234567', 'email' => 'a@b.test', 'company' => 'شركة', 'message' => 'رسالة']);
}

beforeEach(fn () => $this->admin = User::factory()->admin()->create());

it('lists leads, newest first, with search and filters', function () {
    makeLead(['name' => 'أحمد', 'company' => 'ألفا']);
    makeLead(['name' => 'سارة', 'company' => 'بيتا', 'status' => LeadStatus::Closed, 'interest' => 'smart-store']);

    $names = fn ($response) => collect($response->viewData('page')['props']['leads']['data'])->pluck('name')->all();

    expect($names($this->actingAs($this->admin)->get('/admin/leads')))->toBe(['سارة', 'أحمد'])
        ->and($names($this->actingAs($this->admin)->get('/admin/leads?'.http_build_query(['q' => 'ألفا']))))->toBe(['أحمد'])
        ->and($names($this->actingAs($this->admin)->get('/admin/leads?status=closed')))->toBe(['سارة'])
        ->and($names($this->actingAs($this->admin)->get('/admin/leads?interest=smart-store')))->toBe(['سارة'])
        ->and($names($this->actingAs($this->admin)->get('/admin/leads?from=2999-01-01')))->toBe([]);
});

it('searches % and _ literally instead of as wildcards', function () {
    makeLead(['name' => '100% جاد']);
    makeLead(['name' => 'عادي']);

    $found = collect($this->actingAs($this->admin)->get('/admin/leads?q=%25')->viewData('page')['props']['leads']['data'])->pluck('name');

    expect($found->all())->toBe(['100% جاد']);
});

it('rejects an unknown status filter', function () {
    $this->actingAs($this->admin)->get('/admin/leads?status=bogus')->assertSessionHasErrors('status');
});

it('changes a lead status and rejects invalid ones', function () {
    $lead = makeLead();

    $this->actingAs($this->admin)->patch("/admin/leads/{$lead->id}/status", ['status' => 'in_progress'])->assertRedirect();
    expect($lead->fresh()->status)->toBe(LeadStatus::InProgress);

    $this->actingAs($this->admin)->patch("/admin/leads/{$lead->id}/status", ['status' => 'bogus'])->assertSessionHasErrors('status');
    expect($lead->fresh()->status)->toBe(LeadStatus::InProgress);
});

it('adds notes with the author, and requires text', function () {
    $lead = makeLead();

    $this->actingAs($this->admin)->post("/admin/leads/{$lead->id}/notes", ['body' => 'اتصلنا به'])->assertRedirect();
    $this->actingAs($this->admin)->post("/admin/leads/{$lead->id}/notes", ['body' => ''])->assertSessionHasErrors('body');

    expect($lead->notes()->count())->toBe(1)
        ->and($lead->notes()->first()->user_id)->toBe($this->admin->id);
});

it('shows a lead with its product name', function () {
    Product::create(['slug' => 'smart-store', 'name' => 'المتجر', 'name_latin' => 'Smart Store']);
    $lead = makeLead(['interest' => 'smart-store']);

    $this->actingAs($this->admin)->get("/admin/leads/{$lead->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('lead.interest', 'المتجر'));
});

/** Reads the exported CSV back the way a spreadsheet would, as rows of cells. */
function exportedRows($response): array
{
    $csv = $response->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBF");

    $stream = fopen('php://memory', 'w+');
    fwrite($stream, substr($csv, 3));
    rewind($stream);

    $rows = [];
    while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
        $rows[] = $row;
    }

    return $rows;
}

it('exports the filtered leads as CSV', function () {
    makeLead(['name' => 'أحمد', 'company' => 'ألفا']);
    makeLead(['name' => 'سارة', 'company' => 'بيتا']);

    $response = $this->actingAs($this->admin)->get('/admin/leads/export?'.http_build_query(['q' => 'ألفا']));
    $rows = exportedRows($response);

    $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe(LeadCsv::headers())
        ->and($rows[1][2])->toBe('أحمد');
});

it('neutralises spreadsheet formulas in every exported text column', function (string $payload) {
    makeLead(['name' => $payload, 'company' => $payload, 'email' => 'x@y.test', 'message' => $payload, 'phone' => $payload]);

    $row = exportedRows($this->actingAs($this->admin)->get('/admin/leads/export'))[1];

    // name, phone, company, message
    foreach ([2, 3, 5, 9] as $column) {
        expect($row[$column])->toStartWith("'")->and($row[$column])->toEndWith($payload);
    }
})->with([
    'equals' => '=HYPERLINK("http://evil.test","click")',
    'plus' => '+cmd|\' /C calc\'!A0',
    'minus' => '-2+3',
    'at' => '@SUM(1+1)',
    'tab' => "\t=1+1",
    'carriage return' => "\r=1+1",
    'leading space' => ' =1+1',
]);

it('keeps normal phone numbers readable and leaves harmless text alone', function () {
    makeLead(['phone' => '+971501234567', 'name' => 'نص عادي = لا مشكلة']);

    $row = exportedRows($this->actingAs($this->admin)->get('/admin/leads/export'))[1];

    expect($row[3])->toBe('+971501234567')->and($row[2])->toBe('نص عادي = لا مشكلة');
});

it('escapes commas, quotes and line breaks in cells', function () {
    makeLead(['message' => "سطر 1\nسطر \"2\", فاصلة"]);

    expect(exportedRows($this->actingAs($this->admin)->get('/admin/leads/export'))[1][9])->toBe("سطر 1\nسطر \"2\", فاصلة");
});
