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

    public function checkoutUrl(Company $company, string $successUrl, string $cancelUrl): string;

    public function portalUrl(Company $company, string $returnUrl): string;

    /**
     * Stop the subscription at the end of the paid period.
     */
    public function cancel(Company $company): void;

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
