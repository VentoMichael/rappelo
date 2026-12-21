<?php

namespace App\Console\Commands;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Notifications\Billing\TrialEndingSoon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('companies:send-trial-reminders')]
#[Description('E-mail artisans whose free trial ends in 7 days')]
class SendTrialReminders extends Command
{
    /**
     * Runs once a day: the one-day window means each artisan gets the e-mail once.
     */
    public function handle(): int
    {
        $companies = Company::query()
            ->where('status', CompanyStatus::Trialing)
            ->whereBetween('trial_ends_at', [now()->addDays(6), now()->addDays(7)])
            ->get();

        $companies->each(fn (Company $company) => $company->notify(new TrialEndingSoon($company)));

        $this->info("{$companies->count()} rappel(s) de fin d'essai envoyé(s).");

        return self::SUCCESS;
    }
}
