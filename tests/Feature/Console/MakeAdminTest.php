<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('a new admin can sign in straight away', function () {
    $this->artisan('rappelo:admin', ['email' => 'Admin@Example.test'])
        ->expectsQuestion('Mot de passe', 'un-mot-de-passe-long')
        ->assertSuccessful();

    $admin = User::query()->where('email', 'admin@example.test')->sole();
    expect($admin->is_admin)->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('un-mot-de-passe-long', $admin->password))->toBeTrue();
});

test('a short password creates no admin', function () {
    $this->artisan('rappelo:admin', ['email' => 'admin@example.test'])
        ->expectsQuestion('Mot de passe', 'court')
        ->assertFailed();

    expect(User::query()->count())->toBe(0);
});

test('an existing user becomes admin and keeps their password', function () {
    $user = User::factory()->create();

    $this->artisan('rappelo:admin', ['email' => $user->email])->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeTrue()
        ->and($user->fresh()->password)->toBe($user->password);
});
