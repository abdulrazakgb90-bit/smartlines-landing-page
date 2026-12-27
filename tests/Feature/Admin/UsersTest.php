<?php

use App\Enums\UserRole;
use App\Models\User;

beforeEach(fn () => $this->admin = User::factory()->admin()->create());

function newUser(array $overrides = []): array
{
    return $overrides + ['name' => 'محرر جديد', 'email' => 'New@Example.com', 'role' => 'editor', 'password' => 'password123', 'password_confirmation' => 'password123'];
}

it('creates a user with a hashed password, lowercased email and the chosen role', function () {
    $this->actingAs($this->admin)->post('/admin/users', newUser())->assertRedirect('/admin/users');

    $user = User::where('email', 'new@example.com')->first();
    expect($user->role)->toBe(UserRole::Editor)
        ->and($user->password)->not->toBe('password123')
        ->and(Hash::check('password123', $user->password))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();
});

it('validates new users', function (array $overrides, string $field) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($this->admin)->post('/admin/users', newUser($overrides))->assertSessionHasErrors($field);
})->with([
    'duplicate email' => [['email' => 'taken@example.com'], 'email'],
    'unknown role' => [['role' => 'superuser'], 'role'],
    'no password' => [['password' => '', 'password_confirmation' => ''], 'password'],
    'mismatch' => [['password_confirmation' => 'other'], 'password'],
    'short password' => [['password' => 'abc', 'password_confirmation' => 'abc'], 'password'],
]);

it('keeps the password when the field is left empty on edit', function () {
    $user = User::factory()->editor()->create(['password' => 'secret-pass-1']);

    $this->actingAs($this->admin)->put("/admin/users/{$user->id}", ['name' => 'اسم', 'email' => $user->email, 'role' => 'admin', 'password' => '', 'password_confirmation' => ''])
        ->assertRedirect('/admin/users');

    $user->refresh();
    expect($user->role)->toBe(UserRole::Admin)->and(Hash::check('secret-pass-1', $user->password))->toBeTrue();
});

it('does not let an admin change their own role', function () {
    $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", ['name' => 'x', 'email' => $this->admin->email, 'role' => 'editor'])
        ->assertSessionHasErrors('role');

    expect($this->admin->fresh()->role)->toBe(UserRole::Admin);
});

it('does not let an admin delete their own account, but can delete others', function () {
    $other = User::factory()->editor()->create();

    $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}")->assertForbidden();
    $this->actingAs($this->admin)->delete("/admin/users/{$other->id}")->assertRedirect('/admin/users');

    expect(User::find($this->admin->id))->not->toBeNull()->and(User::find($other->id))->toBeNull();
});

it('never exposes password hashes or 2FA secrets to the page', function () {
    User::factory()->editor()->withTwoFactor()->create();

    $response = $this->actingAs($this->admin)->get('/admin/users');

    $response->assertDontSee('two_factor_secret')->assertDontSee('remember_token');
    expect(collect($response->viewData('page')['props']['users'])->first())->not->toHaveKey('password');
});

it('takes effect at once when a user is demoted', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->get('/admin/users')->assertOk();
    $user->update(['role' => UserRole::Editor]);

    $this->actingAs($user->fresh())->get('/admin/users')->assertForbidden();
});
