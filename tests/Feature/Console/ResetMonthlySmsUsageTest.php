<?php

use App\Models\Company;
use App\Models\MessageLog;

test('every artisan starts the month with a full SMS quota', function () {
    $company = Company::factory()->create(['sms_used_this_month' => 100, 'sms_quota' => 100]);

    $this->artisan('companies:reset-sms-usage')->assertSuccessful();

    expect($company->fresh()->sms_used_this_month)->toBe(0)
        ->and($company->fresh()->canSendMessages())->toBeTrue();
});

test('running it again during the month keeps the SMS already sent', function () {
    $company = Company::factory()->create(['sms_used_this_month' => 90]);
    MessageLog::factory()->for($company)->count(3)->create();
    MessageLog::factory()->for($company)->create(['created_at' => now()->subMonthNoOverflow()->startOfMonth()]);

    $this->artisan('companies:reset-sms-usage')->assertSuccessful();

    expect($company->fresh()->sms_used_this_month)->toBe(3);
});
