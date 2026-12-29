<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    $response->assertOk();
});

test('unverified users are redirected to the email verification prompt', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('appearance.edit'));

    $response->assertRedirect(route('verification.notice'));
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')],
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('already verified user visiting verification link is redirected without firing event again', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertNotDispatched(Verified::class);
});

test('a mistyped address is corrected and the link is sent to the right one', function () {
    Notification::fake();
    $company = Company::factory()->create(['email' => 'nora@exmaple.com']);
    $user = User::factory()->unverified()->for($company)->create(['email' => 'nora@exmaple.com']);
    $this->actingAs($user)->get(route('verification.notice'))->assertSee('nora@exmaple.com');

    $this->actingAs($user)
        ->put(route('email.correct'), ['email' => ' Nora@Example.com ', 'current_password' => 'password'])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'verification-link-sent');

    expect($user->fresh()->email)->toBe('nora@example.com')
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse()
        ->and($company->fresh()->email)->toBe('nora@example.com');
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('the address is not corrected without the password, or with an address already used', function (array $input, string $field) {
    Notification::fake();
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->unverified()->create(['email' => 'nora@exmaple.com']);

    $this->actingAs($user)
        ->from(route('verification.notice'))
        ->put(route('email.correct'), $input)
        ->assertSessionHasErrors($field);

    expect($user->fresh()->email)->toBe('nora@exmaple.com');
    Notification::assertNothingSent();
})->with([
    'wrong password' => [['email' => 'nora@example.com', 'current_password' => 'wrong'], 'current_password'],
    'address already used' => [['email' => 'taken@example.com', 'current_password' => 'password'], 'email'],
]);

test('a confirmed address cannot be changed from the confirmation page', function () {
    $user = User::factory()->create(['email' => 'nora@example.com']);

    $this->actingAs($user)
        ->put(route('email.correct'), ['email' => 'other@example.com', 'current_password' => 'password'])
        ->assertForbidden();

    expect($user->fresh()->email)->toBe('nora@example.com');
});
