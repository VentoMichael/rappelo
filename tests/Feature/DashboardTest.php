<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users are sent to their requests', function () {
    $user = User::factory()->forCompany()->create();
    $this->actingAs($user);

    $this->get(route('dashboard'))->assertRedirect(route('app.leads'));
    $this->get(route('app.leads'))->assertOk();
});

test('users without a company cannot open the artisan area', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('app.leads'))->assertForbidden();
});
