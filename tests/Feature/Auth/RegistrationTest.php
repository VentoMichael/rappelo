<?php

use App\Enums\CompanyStatus;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register with their company on a free trial', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'company_name' => 'Plomberie Doe',
        'trade' => 'plombier',
        'phone' => '0470 12 34 56',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $company = auth()->user()->company;
    expect($company->name)->toBe('Plomberie Doe')
        ->and($company->slug)->toBe('plomberie-doe')
        ->and($company->phone)->toBe('+32470123456')
        ->and($company->status)->toBe(CompanyStatus::Trialing)
        ->and($company->terms_accepted_at)->not->toBeNull()
        ->and($company->canSendMessages())->toBeFalse()
        ->and($company->serviceTypes()->pluck('label'))->toContain('Fuite d\'eau');
});

test('registration requires accepting the terms', function () {
    $this->post(route('register.store'), [
        'name' => 'John Doe',
        'company_name' => 'Plomberie Doe',
        'trade' => 'plombier',
        'phone' => '0470 12 34 56',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('terms');

    $this->assertGuest();
});

test('registration requires a Belgian mobile, the only phone that can receive the code', function (string $phone) {
    $this->post(route('register.store'), [
        'name' => 'John Doe',
        'company_name' => 'Plomberie Doe',
        'trade' => 'plombier',
        'phone' => $phone,
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ])->assertSessionHasErrors('phone');

    $this->assertGuest();
})->with(['abc', '04 234 56 78', '+33 6 12 34 56 78']);

test('accounts cannot be opened in bulk from one connection', function () {
    foreach (range(1, 6) as $number) {
        $response = $this->post(route('register.store'), [
            'name' => 'John Doe',
            'company_name' => 'Plomberie Doe',
            'trade' => 'plombier',
            'phone' => '0470 12 34 56',
            'email' => "test{$number}@example.com",
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ]);
        auth()->logout();
    }

    $response->assertSessionHasErrors('email');
    expect(User::query()->count())->toBe(5);
});
