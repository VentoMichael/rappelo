<?php

namespace App\Console\Commands;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('companies:suspend-overdue')]
#[Description('Move ended trials to past due, and suspend artisans whose grace period is over')]
class SuspendOverdueCompanies extends Command
{
    public function handle(): int
    {
        $expiredTrials = Company::query()
            ->where('status', CompanyStatus::Trialing)
            ->where('trial_ends_at', '<', now())
            ->update([
                'status' => CompanyStatus::PastDue,
                'grace_ends_at' => now()->addDays(config('rappelo.grace_days')),
            ]);

        $suspended = Company::query()
            ->where('status', CompanyStatus::PastDue)
            ->where('grace_ends_at', '<', now())
            ->update([
                'status' => CompanyStatus::Suspended,
                'suspended_at' => now(),
            ]);

        $this->info("{$expiredTrials} essai(s) terminé(s), {$suspended} artisan(s) suspendu(s).");

        return self::SUCCESS;
    }
}
