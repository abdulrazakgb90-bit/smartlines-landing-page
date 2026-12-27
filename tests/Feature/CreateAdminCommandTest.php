<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('it creates a verified admin and asks for the password', function () {
    $this->artisan('app:create-admin', ['--name' => 'Admin', '--email' => 'admin@example.test'])
        ->expectsQuestion('Password', 'a-Strong-pass-123!')
        ->expectsQuestion('Confirm password', 'a-Strong-pass-123!')
        ->assertSuccessful();

    $user = User::where('email', 'admin@example.test')->firstOrFail();

    expect($user->role)->toBe(UserRole::Admin)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('a-Strong-pass-123!', $user->password))->toBeTrue();
});

test('it refuses an email that is already used', function () {
    User::factory()->create(['email' => 'admin@example.test']);

    $this->artisan('app:create-admin', ['--name' => 'Admin', '--email' => 'admin@example.test'])
        ->assertFailed();

    expect(User::count())->toBe(1);
});
