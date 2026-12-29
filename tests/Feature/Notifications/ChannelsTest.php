<?php

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Notifications\ArtisanNewLead;
use App\Notifications\SlotsProposed;

test('the client gets an e-mail instead once the artisan\'s SMS are used up', function (int $used, array $channels) {
    $company = Company::factory()->create(['sms_quota' => 100, 'sms_used_this_month' => $used]);
    $lead = Lead::factory()->for($company)->create();

    expect((new SlotsProposed($lead))->via($lead->customer))->toBe($channels);
})->with([
    'SMS left' => [99, ['sms']],
    'no SMS left' => [100, ['mail']],
]);

test('the artisan always gets news of a request', function (array $company, array $channels) {
    $lead = Lead::factory()->for(Company::factory()->create($company))->create();

    expect((new ArtisanNewLead($lead))->via($lead->company))->toBe($channels);
})->with([
    'SMS only' => [['notify_via_mail' => false], ['sms']],
    'SMS only, none left' => [['notify_via_mail' => false, 'sms_used_this_month' => 100], ['sms', 'mail']],
    'SMS only, to a landline' => [['notify_via_mail' => false, 'phone' => '+3242345678'], ['sms', 'mail']],
    'phone changed but not confirmed' => [['notify_via_mail' => false, 'verified_phone' => '+32479999999'], ['mail']],
    'everything turned off' => [['notify_via_mail' => false, 'notify_via_sms' => false], ['mail']],
]);

test('the artisan sees the e-mail of a client who gave no phone', function () {
    $lead = Lead::factory()->for(Customer::factory()->state(['phone' => null, 'email' => 'marie@example.com']))->create();

    expect((new ArtisanNewLead($lead))->toSms($lead->company)->body)
        ->toContain('marie@example.com')
        ->not->toContain('Numéro masqué');
});
