<?php

use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use Database\Seeders\TestNumbersSeeder;

test('the demo artisans get a number and Plomberie Dupont gets known callers, without duplicates', function () {
    config(['rappelo.test.phone' => '0499 99 99 99']);
    $dupont = Company::factory()->create(['slug' => 'plomberie-dupont']);

    $this->seed(TestNumbersSeeder::class);
    $this->seed(TestNumbersSeeder::class);

    expect($dupont->fresh()->twilio_number)->toBe('+3240000001')
        ->and(Customer::query()->where('company_id', $dupont->id)->where('phone', '+32499999999')->count())->toBe(1)
        ->and(Customer::query()->count())->toBe(5)
        ->and(Call::query()->whereIn('from_number', Customer::query()->pluck('phone'))->count())->toBe(5);
});

test('numbers and clients already there are kept', function () {
    config(['rappelo.test.phone' => null]);
    $dupont = Company::factory()->create(['slug' => 'plomberie-dupont', 'twilio_number' => '+3242000000']);
    $other = Company::factory()->create();
    $customer = Customer::factory()->for($dupont)->create(['name' => 'Déjà client', 'phone' => '+32470000001']);

    $this->seed(TestNumbersSeeder::class);

    expect($dupont->fresh()->twilio_number)->toBe('+3242000000')
        ->and($other->fresh()->twilio_number)->toBeNull()
        ->and($customer->fresh()->name)->toBe('Déjà client');
});
