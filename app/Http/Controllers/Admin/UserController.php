<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends AdminController
{
    public function index(): Response
    {
        return Inertia::render('admin/users/Index', [
            'users' => User::orderBy('name')->get()->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role->value,
                'two_factor' => $u->two_factor_confirmed_at !== null,
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/Form', ['user' => null, 'roles' => $this->roles()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password', 'role']));
        // An admin created this account, so there is no signup email to confirm.
        $user->forceFill(['email_verified_at' => now()]);
        $user->save();

        $this->flash(__('admin.saved'));

        return to_route('admin.users.index');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('admin/users/Form', [
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role->value],
            'roles' => $this->roles(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'role']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);
        $this->flash(__('admin.saved'));

        return to_route('admin.users.index');
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();
        $this->flash(__('admin.deleted'));

        return to_route('admin.users.index');
    }

    /** @return array<int, string> */
    private function roles(): array
    {
        return array_map(fn (UserRole $r) => $r->value, UserRole::cases());
    }
}
