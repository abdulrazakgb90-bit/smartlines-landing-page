<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Http\Requests\Admin\LeadFilterRequest;
use App\Http\Requests\Admin\LeadNoteRequest;
use App\Http\Requests\Admin\LeadStatusRequest;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Service;
use App\Support\LeadCsv;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends AdminController
{
    public function index(LeadFilterRequest $request): Response
    {
        $leads = $request->leads()->paginate(20)->withQueryString();
        $interests = $this->interestNames();

        return Inertia::render('admin/leads/Index', [
            'leads' => $this->paginated($leads, fn (Lead $l) => [
                'id' => $l->id,
                'name' => $l->name,
                'company' => $l->company,
                'phone' => $l->phone,
                'email' => $l->email,
                'interest' => $l->interest ? ($interests[$l->interest] ?? $l->interest) : null,
                'status' => $l->status->value,
                'created_at' => $l->created_at?->toIso8601String(),
            ]),
            'filters' => $request->safe()->only(['q', 'status', 'interest', 'from', 'to']) + ['q' => '', 'status' => '', 'interest' => '', 'from' => '', 'to' => ''],
            'statuses' => array_map(fn (LeadStatus $s) => $s->value, LeadStatus::cases()),
            'interestOptions' => collect($interests)->map(fn ($name, $slug) => ['value' => $slug, 'label' => $name])->values(),
        ]);
    }

    public function show(Lead $lead): Response
    {
        $lead->load('notes.user');
        $interests = $this->interestNames();

        return Inertia::render('admin/leads/Show', [
            'lead' => [
                'id' => $lead->id,
                'name' => $lead->name,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'company' => $lead->company,
                'interest' => $lead->interest ? ($interests[$lead->interest] ?? $lead->interest) : null,
                'contact_method' => $lead->contact_method?->value,
                'message' => $lead->message,
                'status' => $lead->status->value,
                'ip_address' => $lead->ip_address,
                'created_at' => $lead->created_at?->toIso8601String(),
                'notes' => $lead->notes->map(fn ($n) => [
                    'id' => $n->id,
                    'body' => $n->body,
                    'author' => $n->user?->name,
                    'created_at' => $n->created_at?->toIso8601String(),
                ])->values(),
            ],
            'statuses' => array_map(fn (LeadStatus $s) => $s->value, LeadStatus::cases()),
        ]);
    }

    public function status(LeadStatusRequest $request, Lead $lead): RedirectResponse
    {
        $lead->update(['status' => $request->validated('status')]);
        $this->flash(__('admin.leads.status_saved'));

        return back();
    }

    public function note(LeadNoteRequest $request, Lead $lead): RedirectResponse
    {
        $lead->notes()->create(['user_id' => $request->user()->id, 'body' => $request->validated('body')]);
        $this->flash(__('admin.leads.note_saved'));

        return back();
    }

    /** CSV of the current search and filters, with spreadsheet formulas neutralised. */
    public function export(LeadFilterRequest $request): StreamedResponse
    {
        $query = $request->leads();
        $interests = $this->interestNames();

        return response()->streamDownload(function () use ($query, $interests) {
            $out = fopen('php://output', 'w') ?: throw new \RuntimeException('Cannot open the output stream.');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads the Arabic as UTF-8.
            LeadCsv::write($out, $query, $interests);
            fclose($out);
        }, 'leads-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array<string, string> slug => display name */
    private function interestNames(): array
    {
        return Product::pluck('name', 'slug')->all() + Service::pluck('name', 'slug')->all();
    }
}
