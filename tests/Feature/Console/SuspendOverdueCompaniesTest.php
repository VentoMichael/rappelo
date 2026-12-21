<?php

use App\Enums\CompanyStatus;
use App\Models\Company;

test('an ended trial starts the grace period and an ended grace period suspends the artisan', function () {
    $this->freezeSecond();
    $endedTrial = Company::factory()->create(['status' => CompanyStatus::Trialing, 'trial_ends_at' => now()->subDay()]);
    $runningTrial = Company::factory()->create(['status' => CompanyStatus::Trialing, 'trial_ends_at' => now()->addDay()]);
    $overdue = Company::factory()->create(['status' => CompanyStatus::PastDue, 'grace_ends_at' => now()->subDay()]);

    $this->artisan('companies:suspend-overdue')->assertSuccessful();

    expect($endedTrial->fresh())
        ->status->toBe(CompanyStatus::PastDue)
        ->grace_ends_at->toEqual(now()->addDays(7));
    expect($runningTrial->fresh()->status)->toBe(CompanyStatus::Trialing);
    expect($overdue->fresh())
        ->status->toBe(CompanyStatus::Suspended)
        ->suspended_at->not->toBeNull();
});
