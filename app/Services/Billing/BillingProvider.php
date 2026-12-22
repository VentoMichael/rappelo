<?php

namespace App\Services\Billing;

use App\Models\Company;
use Carbon\CarbonImmutable;

/**
 * Everything Rappelo needs from a payment provider. The rest of the app only
 * talks to this interface, so Stripe can be swapped for Mollie later.
 */
interface BillingProvider
{
    public function name(): string;

    /**
     * Whether keys and price are configured. When not, the app hides online payment.
     */
    public function isConfigured(): bool;

    /**
     * The recurring prices artisans can choose from, monthly first.
     *
     * @return list<Plan>
     */
    public function plans(): array;

    public function checkoutUrl(Company $company, Plan $plan, string $successUrl, string $cancelUrl): string;

    public function portalUrl(Company $company, string $returnUrl): string;

    /**
     * Stop the subscription at the end of the paid period.
     *
     * @throws BillingFailed
     */
    public function cancel(Company $company): void;

    /**
     * Stop every subscription at once, without any further payment. Used when
     * the account is deleted, or when the current period was never paid.
     *
     * @throws BillingFailed
     */
    public function cancelNow(Company $company): void;

    public function resume(Company $company): void;

    /**
     * Current subscription state, refreshed from the provider.
     */
    public function subscriptionStatus(Company $company): SubscriptionStatus;

    /**
     * Subscription state from our local copy, without calling the provider.
     */
    public function storedStatus(Company $company): SubscriptionStatus;

    /**
     * @return list<InvoiceData>
     */
    public function invoices(Company $company, CarbonImmutable $since): array;
}
