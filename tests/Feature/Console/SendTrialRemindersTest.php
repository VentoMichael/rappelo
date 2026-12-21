<?php

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Notifications\Billing\TrialEndingSoon;
use Illuminate\Support\Facades\Notification;

test('artisans are reminded once, a week before their trial ends', function () {
    Notification::fake();
    $this->freezeTime();
    $endingInAWeek = Company::factory()->create(['status' => CompanyStatus::Trialing, 'trial_ends_at' => now()->addDays(7)->subHour()]);
    $endingLater = Company::factory()->create(['status' => CompanyStatus::Trialing, 'trial_ends_at' => now()->addDays(8)]);
    $alreadyPaying = Company::factory()->create(['status' => CompanyStatus::Active, 'trial_ends_at' => now()->addDays(7)->subHour()]);

    $this->artisan('companies:send-trial-reminders')->assertSuccessful();

    Notification::assertSentTo($endingInAWeek, TrialEndingSoon::class);
    Notification::assertNotSentTo([$endingLater, $alreadyPaying], TrialEndingSoon::class);
});
