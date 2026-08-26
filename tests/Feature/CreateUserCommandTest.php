<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the create user command hashes the password', function () {
    $this->artisan('user:create', [
        'email' => 'login@example.com',
        'password' => 'secret-password',
        '--name' => 'Login User',
    ])->assertSuccessful();

    $user = User::query()->where('email', 'login@example.com')->firstOrFail();

    expect($user->name)->toBe('Login User')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue()
        ->and($user->password)->not->toBe('secret-password');
});

test('the create user command updates an existing user', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'old-password',
    ]);

    $this->artisan('user:create', [
        'email' => $user->email,
        'password' => 'new-password',
    ])->assertSuccessful();

    expect(User::query()->count())->toBe(1)
        ->and(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});
