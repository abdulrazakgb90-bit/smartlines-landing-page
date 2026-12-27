<?php

use App\Models\User;

test('there is no registration page', function () {
    $this->get('/register')->assertNotFound();
});

test('registration cannot be posted', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertStatus(404);

    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});
