<?php

namespace App\Services\Billing;

use App\Models\Company;
use Carbon\CarbonImmutable;
use Laravel\Cashier\Invoice as CashierInvoice;

class StripeBillingProvider implements BillingProvider
{
    public const SUBSCRIPTION = 'default';

    public function name(): string
    {
        return 'stripe';
    }

    public function isConfigured(): bool
    {
        return filled(config('cashier.secret')) && filled(config('rappelo.billing.price'));
    }

    public function checkoutUrl(Company $company, string $successUrl, string $cancelUrl): string
    {
        $company->createOrGetStripeCustomer();

        return $company->newSubscription(self::SUBSCRIPTION, config('rappelo.billing.price'))
            ->checkout([
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'locale' => 'fr',
                'tax_id_collection' => ['enabled' => true],
                'customer_update' => ['name' => 'auto', 'address' => 'auto'],
                'billing_address_collection' => 'required',
            ])
            ->asStripeCheckoutSession()
            ->url;
    }

    public function portalUrl(Company $company, string $returnUrl): string
    {
        $company->createOrGetStripeCustomer();

        return $company->billingPortalUrl($returnUrl);
    }

    public function cancel(Company $company): void
    {
        $company->subscription(self::SUBSCRIPTION)?->cancel();
    }

    public function resume(Company $company): void
    {
        $subscription = $company->subscription(self::SUBSCRIPTION);

        if ($subscription?->onGracePeriod()) {
            $subscription->resume();
        }
    }

    public function subscriptionStatus(Company $company): SubscriptionStatus
    {
        $subscription = $company->subscription(self::SUBSCRIPTION);

        if ($subscription === null) {
            return new SubscriptionStatus(SubscriptionState::None);
        }

        $subscription->syncStripeStatus();

        return $this->storedStatus($company);
    }

    public function storedStatus(Company $company): SubscriptionStatus
    {
        $subscription = $company->subscription(self::SUBSCRIPTION);

        if ($subscription === null) {
            return new SubscriptionStatus(SubscriptionState::None);
        }

        $endsAt = $subscription->ends_at === null ? null : CarbonImmutable::instance($subscription->ends_at);

        return match (true) {
            $subscription->ended() => new SubscriptionStatus(SubscriptionState::Ended, $endsAt),
            $subscription->onGracePeriod() => new SubscriptionStatus(SubscriptionState::Cancelling, $endsAt),
            $subscription->pastDue(), $subscription->stripe_status === 'unpaid' => new SubscriptionStatus(SubscriptionState::PastDue),
            $subscription->active() => new SubscriptionStatus(SubscriptionState::Active),
            default => new SubscriptionStatus(SubscriptionState::None),
        };
    }

    public function invoices(Company $company, CarbonImmutable $since): array
    {
        if (! $company->hasStripeId()) {
            return [];
        }

        $invoices = $company->invoicesIncludingPending(['created' => ['gte' => $since->getTimestamp()], 'limit' => 100])
            ->map(function (CashierInvoice $invoice): InvoiceData {
                $stripe = $invoice->asStripeInvoice();
                $excl = (int) ($stripe->total_excluding_tax ?? $stripe->subtotal);
                $date = fn (?int $timestamp) => $timestamp ? CarbonImmutable::createFromTimestamp($timestamp, config('app.timezone')) : null;

                return new InvoiceData(
                    providerInvoiceId: $stripe->id,
                    number: $stripe->number,
                    status: (string) $stripe->status,
                    amountExclVat: $excl,
                    vat: (int) $stripe->total - $excl,
                    amountInclVat: (int) $stripe->total,
                    currency: (string) $stripe->currency,
                    periodStart: $date($stripe->period_start),
                    periodEnd: $date($stripe->period_end),
                    issuedAt: $date($stripe->created),
                    paidAt: $date($stripe->status_transitions->paid_at ?? null),
                    pdfUrl: $stripe->invoice_pdf,
                );
            })
            ->all();

        return array_values($invoices);
    }
}
