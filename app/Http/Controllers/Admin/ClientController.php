<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Requests\Admin\ClientRequest;
use App\Http\Requests\Admin\ReorderRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends AdminController
{
    use ReordersRecords;

    public function index(): Response
    {
        return Inertia::render('admin/clients/Index', [
            'items' => Client::ordered()->with('logo')->get()->map(fn (Client $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'is_visible' => $c->is_visible,
                'is_placeholder' => $c->is_placeholder,
                'logo' => MediaController::summary($c->logo),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/clients/Form', ['client' => null]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        Client::create([...$request->validated(), 'sort_order' => $this->nextOrder(Client::class)]);
        $this->flash(__('admin.saved'));

        return to_route('admin.clients.index');
    }

    public function edit(Client $client): Response
    {
        return Inertia::render('admin/clients/Form', [
            'client' => [
                ...$client->only(['id', 'name', 'logo_id', 'url', 'is_visible', 'is_placeholder']),
                'logo' => MediaController::summary($client->logo),
            ],
        ]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());
        $this->flash(__('admin.saved'));

        return to_route('admin.clients.index');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();
        $this->flash(__('admin.deleted'));

        return to_route('admin.clients.index');
    }

    public function reorder(ReorderRequest $request): RedirectResponse
    {
        $this->applyOrder(Client::class, $request);

        return back();
    }
}
