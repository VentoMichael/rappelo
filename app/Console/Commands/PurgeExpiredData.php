<?php

namespace App\Console\Commands;

use App\Enums\CompanyStatus;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\MessageLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('rappelo:purge-expired-data')]
#[Description('Delete personal data past its retention period (GDPR), and the data of artisans who left 30 days ago')]
class PurgeExpiredData extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subMonths(config('rappelo.retention_months'));

        $leads = 0;

        Lead::query()
            ->withoutGlobalScopes()
            ->with('photos')
            ->where('created_at', '<', $cutoff)
            ->lazyById()
            ->each(function (Lead $lead) use (&$leads): void {
                Storage::disk('local')->delete($lead->photos->pluck('path')->all());
                $lead->delete();
                $leads++;
            });

        $calls = Call::query()->withoutGlobalScopes()->where('created_at', '<', $cutoff)->delete();

        MessageLog::query()->withoutGlobalScopes()->where('created_at', '<', $cutoff)->update(['recipient' => 'supprimé', 'body' => '']);

        $customers = Customer::query()
            ->withoutGlobalScopes()
            ->where('updated_at', '<', $cutoff)
            ->whereDoesntHave('leads', fn ($query) => $query->withoutGlobalScopes())
            ->delete();

        $companies = $this->purgeCancelledCompanies();

        $this->info("{$leads} demande(s), {$calls} appel(s), {$customers} client(s) supprimés ; {$companies} artisan(s) résilié(s) purgé(s).");

        return self::SUCCESS;
    }

    /**
     * Artisans who cancelled more than 30 days ago: their clients' data goes,
     * their invoices stay (accounting records) and their Rappelo number is released.
     */
    private function purgeCancelledCompanies(): int
    {
        $companies = Company::query()
            ->where('status', CompanyStatus::Cancelled)
            ->whereNull('data_purged_at')
            ->where('cancelled_at', '<', now()->subDays(config('rappelo.cancelled_retention_days')))
            ->get();

        foreach ($companies as $company) {
            Lead::query()->withoutGlobalScopes()->where('company_id', $company->id)->with('photos')->lazyById()
                ->each(function (Lead $lead): void {
                    Storage::disk('local')->delete($lead->photos->pluck('path')->all());
                    $lead->delete();
                });

            Call::query()->withoutGlobalScopes()->where('company_id', $company->id)->delete();
            Customer::query()->withoutGlobalScopes()->where('company_id', $company->id)->delete();
            MessageLog::query()->withoutGlobalScopes()->where('company_id', $company->id)->update(['recipient' => 'supprimé', 'body' => '']);

            $company->update(['twilio_number' => null, 'data_purged_at' => now()]);
            AuditLog::record('company.data_purged', $company);
        }

        return $companies->count();
    }
}
