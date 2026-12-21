<?php

namespace App\Console\Commands;

use App\Jobs\SyncCompanyBilling;
use App\Models\Company;
use App\Services\Billing\BillingProvider;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:sync {--days=35 : How many days of invoices to re-read} {--company= : Only this company id}')]
#[Description('Re-read subscriptions and invoices from the payment provider, to fix any missed webhook')]
class SyncBilling extends Command
{
    public function handle(BillingProvider $billing): int
    {
        if (! $billing->isConfigured()) {
            $this->warn('Paiement en ligne non configuré : rien à synchroniser.');

            return self::SUCCESS;
        }

        $count = 0;

        Company::query()
            ->whereNotNull('stripe_id')
            ->when($this->option('company'), fn ($query, $id) => $query->whereKey($id))
            ->lazyById()
            ->each(function (Company $company) use (&$count): void {
                SyncCompanyBilling::dispatch($company, (int) $this->option('days'));
                $count++;
            });

        $this->info("{$count} artisan(s) à synchroniser.");

        return self::SUCCESS;
    }
}
