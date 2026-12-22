<?php

use App\Models\Lead;
use App\Models\User;
use App\Notifications\LoginLink;
use App\Support\MagicLink;
use Illuminate\Support\Facades\Notification;

test('the link in a notification signs the artisan in and opens the request', function () {
    $user = User::factory()->forCompany()->create();
    $lead = Lead::factory()->for($user->company)->create();

    $this->get(MagicLink::forLead($lead))->assertRedirect(route('app.leads.show', $lead));

    $this->assertAuthenticatedAs($user);
});

test('an expired link is refused', function () {
    $user = User::factory()->forCompany()->create();
    $link = MagicLink::forUser($user);

    $this->travel(config('rappelo.magic_link_hours') + 1)->hours();

    $this->get($link)->assertForbidden();
    $this->assertGuest();
});

test('a tampered link is refused', function () {
    $user = User::factory()->forCompany()->create();
    $other = User::factory()->forCompany()->create();

    $link = str_replace("/lien/{$user->id}", "/lien/{$other->id}", MagicLink::forUser($user));

    $this->get($link)->assertForbidden();
    $this->assertGuest();
});

test('an artisan asks for a login link from the login page', function () {
    Notification::fake();
    $user = User::factory()->forCompany()->create(['email' => 'dupont@example.com']);

    $this->get(route('login'))->assertSee(route('login-link.create'));

    $this->from(route('login-link.create'))
        ->post(route('login-link.store'), ['email' => 'dupont@example.com'])
        ->assertRedirect(route('login-link.create'))
        ->assertSessionHas('status');

    Notification::assertSentTo($user, LoginLink::class);
});

test('asking a login link for an unknown address gives the same answer and sends nothing', function () {
    Notification::fake();

    $this->from(route('login-link.create'))
        ->post(route('login-link.store'), ['email' => 'inconnu@example.com'])
        ->assertRedirect(route('login-link.create'))
        ->assertSessionHas('status');

    Notification::assertNothingSent();
});

test('the e-mailed login link signs that artisan in', function () {
    $user = User::factory()->forCompany()->create();

    $mail = (new LoginLink)->toMail($user);
    $this->get($mail->actionUrl)->assertRedirect(route('app.leads'));

    $this->assertAuthenticatedAs($user);
});

test('a link never opens an admin account', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->get(MagicLink::forUser($admin))->assertRedirect(route('login'));

    $this->assertGuest();
});

test('an admin asking for a login link gets the usual answer and no e-mail', function () {
    Notification::fake();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->post(route('login-link.store'), ['email' => $admin->email])->assertSessionHas('status');

    Notification::assertNothingSent();
});

test('a link still asks for the two-factor code, then opens the request', function () {
    $user = User::factory()->forCompany()->withTwoFactor()->create();
    $lead = Lead::factory()->for($user->company)->create();

    $this->get(MagicLink::forLead($lead))->assertRedirect(route('two-factor.login'));
    $this->assertGuest();

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('app.leads.show', $lead));
    $this->assertAuthenticatedAs($user);
});
