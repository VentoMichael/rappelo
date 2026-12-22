<?php

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;

test('the request export only contains the artisan\'s own requests', function () {
    $user = User::factory()->forCompany()->create();
    $customer = Customer::factory()->for($user->company)->create(['name' => 'Marie Lambert', 'phone' => '+32470123456']);
    Lead::factory()->for($user->company)->for($customer)->urgent()->create(['description' => 'Fuite sous l\'évier']);
    Lead::factory()->create(['description' => 'Demande d\'un autre artisan']);

    $csv = $this->actingAs($user)->get(route('app.export.leads'))->assertOk()->assertDownload()->streamedContent();

    expect($csv)->toContain('Marie Lambert', '0470 12 34 56', 'Fuite sous l\'évier', 'oui')
        ->not->toContain('Demande d\'un autre artisan');
});

test('a client cannot slip a spreadsheet formula into an export', function (string $formula) {
    $user = User::factory()->forCompany()->create();
    Customer::factory()->for($user->company)->create(['name' => $formula]);

    $csv = $this->actingAs($user)->get(route('app.export.customers'))->assertOk()->streamedContent();

    expect($csv)->toContain("'{$formula}");
})->with(['=1+1', '+1+1', '-1+1', '@SUM(A1)']);
