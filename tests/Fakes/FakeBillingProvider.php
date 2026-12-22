<?php

namespace Tests\Fakes;

use App\Models\Company;
use App\Services\Billing\BillingFailed;
use App\Services\Billing\BillingProvider;
use App\Services\Billing\InvoiceData;
use App\Services\Billing\Plan;
use App\Services\Billing\SubscriptionState;
use App\Services\Billing\SubscriptionStatus;
use Carbon\CarbonImmutable;

/**
 * In-memory payment provider: tests set the state and invoices it reports.
 */
class FakeBillingProvider implements BillingProvider
{
    public SubscriptionState $state = SubscriptionState::None;

    public ?CarbonImmutable $endsAt = null;

    /** @var list<InvoiceData> */
    public array $invoices = [];

    /** @var list<string> */
    public array $calls = [];

    public bool $fails = false;

    public ?string $checkoutPlanId = null;

    public ?CarbonImmutable $trialEndsAt = null;

    public ?string $planId = null;

    public function __construct(public bool $configured = true) {}

    public function name(): string
    {
        return 'fake';
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function plans(): array
    {
        return [
            new Plan('price_monthly', Plan::MONTH, 2990),
            new Plan('price_yearly', Plan::YEAR, 29900),
        ];
    }

    public function checkoutUrl(Company $company, Plan $plan, string $successUrl, string $cancelUrl): string
    {
        $this->calls[] = 'checkout';
        $this->checkoutPlanId = $plan->id;

        return 'https://pay.example.test/checkout?success='.urlencode($successUrl);
    }

    public function portalUrl(Company $company, string $returnUrl): string
    {
        $this->calls[] = 'portal';

        return 'https://pay.example.test/portal';
    }

    public function cancel(Company $company): void
    {
        $this->calls[] = 'cancel';
        $this->state = SubscriptionState::Cancelling;
        $this->endsAt = CarbonImmutable::now()->addDays(20);
    }

    public function cancelNow(Company $company): void
    {
        if ($this->fails) {
            throw new BillingFailed('Stripe is down');
        }

        $this->calls[] = 'cancelNow';
        $this->state = SubscriptionState::Ended;
    }

    public function resume(Company $company): void
    {
        $this->calls[] = 'resume';
        $this->state = SubscriptionState::Active;
        $this->endsAt = null;
    }

    public function subscriptionStatus(Company $company): SubscriptionStatus
    {
        return $this->storedStatus($company);
    }

    public function storedStatus(Company $company): SubscriptionStatus
    {
        return new SubscriptionStatus($this->state, $this->endsAt, $this->trialEndsAt, $this->planId);
    }

    public function invoices(Company $company, CarbonImmutable $since): array
    {
        return $this->invoices;
    }

    public static function invoice(string $id, string $status = 'paid', int $total = 3509): InvoiceData
    {
        $issuedAt = CarbonImmutable::now()->subDays(2);

        return new InvoiceData(
            providerInvoiceId: $id,
            number: 'RAP-'.$id,
            status: $status,
            amountExclVat: (int) round($total / 1.21),
            vat: $total - (int) round($total / 1.21),
            amountInclVat: $total,
            currency: 'eur',
            periodStart: $issuedAt,
            periodEnd: $issuedAt->addMonth(),
            issuedAt: $issuedAt,
            paidAt: $status === 'paid' ? $issuedAt : null,
            pdfUrl: 'https://pay.example.test/'.$id.'.pdf',
        );
    }
}
