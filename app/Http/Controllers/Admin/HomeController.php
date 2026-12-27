<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Media;
use App\Models\Post;
use App\Models\Product;
use App\Models\Service;
use App\Models\Work;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends AdminController
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        // Lead data is only loaded for users allowed to read leads, not just hidden in the page.
        $canSeeLeads = $user->can('viewAny', Lead::class);

        return Inertia::render('admin/Home', [
            'newLeads' => $canSeeLeads ? Lead::where('status', LeadStatus::New)->count() : null,
            'latestLeads' => $canSeeLeads
                ? Lead::latest('id')->limit(5)->get(['id', 'name', 'company', 'status', 'created_at'])
                    ->map(fn (Lead $l) => ['id' => $l->id, 'name' => $l->name, 'company' => $l->company, 'status' => $l->status->value, 'created_at' => $l->created_at?->toIso8601String()])
                : null,
            'latestPosts' => Post::latest('id')->limit(5)->get(['id', 'title', 'status', 'created_at'])
                ->map(fn (Post $p) => ['id' => $p->id, 'title' => $p->title, 'status' => $p->status->value, 'created_at' => $p->created_at?->toIso8601String()]),
            'counts' => [
                'products' => $user->can('viewAny', Product::class) ? Product::count() : null,
                'services' => $user->can('viewAny', Service::class) ? Service::count() : null,
                'works' => Work::count(),
                'clients' => Client::count(),
                'media' => Media::count(),
            ],
        ]);
    }
}
