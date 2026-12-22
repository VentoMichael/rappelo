<?php

namespace App\Jobs;

use App\Enums\CompanyStatus;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Invoice;
use App\Notifications\Billing\PaymentFailed;
use App\Notifications\Billing\SubscriptionEnded;
use App\Services\Billing\BillingProvider;
use App\Services\Billing\SubscriptionState;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Brings one artisan in line with the payment provider: their status
 * (active, past due, cancelled) and our copy of their invoices.
 * Run by webhooks in real time, every night for all artisans, and on demand from the admin.
 * A webhook that arrives while the job runs queues another one: nothing is missed.
 */
class SyncCompanyBilling implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Company $company, public ?int $days = null) {}

    public function uniqueId(): string
    {
        return (string) $this->company->id;
    }

    public function handle(BillingProvider $billing): void
    {
        if (! $billing->isConfigured()) {
            return;
        }

        $company = $this->company;

        $this->syncStatus($company, $billing);
        $this->syncInvoices($company, $billing);
    }

    private function syncStatus(Company $company, BillingProvider $billing): void
    {
        $status = $billing->subscriptionStatus($company);

        match ($status->state) {
            SubscriptionState::Active, SubscriptionState::Cancelling => $this->activate($company),
            SubscriptionState::PastDue => $this->markPastDue($company),
            SubscriptionState::Ended => $this->markCancelled($company),
            SubscriptionState::None => null,
        };
    }

    private function activate(Company $company): void
    {
        // Suspended by an admin (an unpaid artisan has a grace period on record):
        // a running subscription must not undo their decision.
        $isSuspendedByAdmin = $company->status === CompanyStatus::Suspended && $company->grace_ends_at === null;

        if ($company->status === CompanyStatus::Active || $isSuspendedByAdmin) {
            return;
        }

        $company->update([
            'status' => CompanyStatus::Active,
            'trial_ends_at' => null,
            'grace_ends_at' => null,
            'suspended_at' => null,
            'cancelled_at' => null,
            'data_purged_at' => null,
        ]);

        AuditLog::record('billing.activated', $company);
    }

    private function markPastDue(Company $company): void
    {
        if (in_array($company->status, [CompanyStatus::PastDue, CompanyStatus::Suspended], true)) {
            return;
        }

        $company->update([
            'status' => CompanyStatus::PastDue,
            'grace_ends_at' => now()->addDays(config('rappelo.grace_days')),
        ]);

        $company->notify(new PaymentFailed($company));
        AuditLog::record('billing.past_due', $company);
    }

    private function markCancelled(Company $company): void
    {
        if ($company->status === CompanyStatus::Cancelled) {
            return;
        }

        $company->update(['status' => CompanyStatus::Cancelled, 'cancelled_at' => now()]);

        $company->notify(new SubscriptionEnded($company));
        AuditLog::record('billing.cancelled', $company);
    }

    private function syncInvoices(Company $company, BillingProvider $billing): void
    {
        $since = CarbonImmutable::now()->subDays($this->days ?? config('rappelo.billing.sync_days'));

        foreach ($billing->invoices($company, $since) as $data) {
            $invoice = Invoice::query()->updateOrCreate(
                ['provider_invoice_id' => $data->providerInvoiceId],
                [
                    'company_id' => $company->id,
                    'provider' => $billing->name(),
                    'number' => $data->number,
                    'status' => $data->status,
                    'amount_excl_vat' => $data->amountExclVat,
                    'vat' => $data->vat,
                    'amount_incl_vat' => $data->amountInclVat,
                    'currency' => $data->currency,
                    'period_start' => $data->periodStart,
                    'period_end' => $data->periodEnd,
                    'issued_at' => $data->issuedAt,
                    'paid_at' => $data->paidAt,
                    'pdf_url' => $data->pdfUrl,
                    'hosted_invoice_url' => $data->hostedInvoiceUrl,
                    'buyer_name' => $data->buyerName ?? $company->name,
                    'buyer_vat_number' => $data->buyerVatNumber ?? $company->vat_number,
                    'buyer_address' => $data->buyerAddress ?? $company->billingAddressLines(),
                    'synced_at' => now(),
                ],
            );

            if ($data->buyerVatNumber !== null && blank($company->vat_number)) {
                $company->update(['vat_number' => $data->buyerVatNumber]);
            }

            if ($invoice->awaitsPeppol()) {
                $invoice->update(['peppol_status' => Invoice::PEPPOL_QUEUED]);
                SendInvoiceToPeppol::dispatch($invoice);
            }
        }
    }
}
