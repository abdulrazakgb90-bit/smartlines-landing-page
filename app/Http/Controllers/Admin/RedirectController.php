<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\RedirectRequest;
use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RedirectController extends AdminController
{
    public function index(): Response
    {
        return Inertia::render('admin/redirects/Index', [
            'items' => Redirect::orderBy('from_path')->get(['id', 'from_path', 'to_path', 'status_code', 'is_active']),
        ]);
    }

    public function store(RedirectRequest $request): RedirectResponse
    {
        Redirect::create($request->validated());
        $this->flash(__('admin.saved'));

        return back();
    }

    public function update(RedirectRequest $request, Redirect $redirect): RedirectResponse
    {
        $redirect->update($request->validated());
        $this->flash(__('admin.saved'));

        return back();
    }

    public function destroy(Redirect $redirect): RedirectResponse
    {
        $redirect->delete();
        $this->flash(__('admin.deleted'));

        return back();
    }
}
