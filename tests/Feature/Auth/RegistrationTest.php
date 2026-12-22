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
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $company = auth()->user()->company;
    expect($company->name)->toBe('Plomberie Doe')
        ->and($company->slug)->toBe('plomberie-doe')
        ->and($company->phone)->toBe('+32470123456')
        ->and($company->status)->toBe(CompanyStatus::Trialing)
        ->and($company->serviceTypes()->pluck('label'))->toContain('Fuite d\'eau');
});

test('registration requires a valid phone number', function () {
    $this->post(route('register.store'), [
        'name' => 'John Doe',
        'company_name' => 'Plomberie Doe',
        'trade' => 'plombier',
        'phone' => 'abc',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('phone');

    $this->assertGuest();
});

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
        ]);
        auth()->logout();
    }

    $response->assertSessionHasErrors('email');
    expect(User::query()->count())->toBe(5);
});
