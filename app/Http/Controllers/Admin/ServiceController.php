<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Requests\Admin\ReorderRequest;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends AdminController
{
    use ReordersRecords;

    public function index(): Response
    {
        return Inertia::render('admin/services/Index', [
            'items' => Service::ordered()->get(['id', 'slug', 'name', 'summary', 'is_visible'])->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/services/Form', ['service' => null, 'arts' => ServiceRequest::ARTS]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        Service::create([...$request->validated(), 'sort_order' => $this->nextOrder(Service::class)]);
        $this->flash(__('admin.saved'));

        return to_route('admin.services.index');
    }

    public function edit(Service $service): Response
    {
        return Inertia::render('admin/services/Form', [
            'service' => $service->only(['id', 'slug', 'name', 'summary', 'bullets', 'art', 'is_visible']),
            'arts' => ServiceRequest::ARTS,
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());
        $this->flash(__('admin.saved'));

        return to_route('admin.services.index');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();
        $this->flash(__('admin.deleted'));

        return to_route('admin.services.index');
    }

    public function reorder(ReorderRequest $request): RedirectResponse
    {
        $this->applyOrder(Service::class, $request);

        return back();
    }
}
