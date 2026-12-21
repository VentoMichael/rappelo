<?php

use App\Models\Lead;
use App\Models\User;
use App\Support\MagicLink;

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
