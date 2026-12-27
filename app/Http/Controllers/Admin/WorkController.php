<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Requests\Admin\ReorderRequest;
use App\Http\Requests\Admin\WorkRequest;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WorkController extends AdminController
{
    use ReordersRecords;

    public function index(): Response
    {
        return Inertia::render('admin/works/Index', [
            'items' => Work::ordered()->with('image')->get()->map(fn (Work $w) => [
                'id' => $w->id,
                'title' => $w->title,
                'type' => $w->type,
                'is_visible' => $w->is_visible,
                'is_placeholder' => $w->is_placeholder,
                'image' => MediaController::summary($w->image),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/works/Form', ['work' => null]);
    }

    public function store(WorkRequest $request): RedirectResponse
    {
        Work::create([...$request->validated(), 'sort_order' => $this->nextOrder(Work::class)]);
        $this->flash(__('admin.saved'));

        return to_route('admin.works.index');
    }

    public function edit(Work $work): Response
    {
        return Inertia::render('admin/works/Form', [
            'work' => [
                ...$work->only(['id', 'title', 'type', 'description', 'image_id', 'url', 'is_visible', 'is_placeholder']),
                'image' => MediaController::summary($work->image),
            ],
        ]);
    }

    public function update(WorkRequest $request, Work $work): RedirectResponse
    {
        $work->update($request->validated());
        $this->flash(__('admin.saved'));

        return to_route('admin.works.index');
    }

    public function destroy(Work $work): RedirectResponse
    {
        $work->delete();
        $this->flash(__('admin.deleted'));

        return to_route('admin.works.index');
    }

    public function reorder(ReorderRequest $request): RedirectResponse
    {
        $this->applyOrder(Work::class, $request);

        return back();
    }
}
