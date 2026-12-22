<?php

namespace App\Services\Billing;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Invoice as CashierInvoice;
use Laravel\Cashier\Subscription;
use Stripe\Exception\ApiErrorException;
use Stripe\Price;
use Stripe\Subscription as StripeSubscription;

class StripeBillingProvider implements BillingProvider
{
    public const SUBSCRIPTION = 'default';

    public function name(): string
    {
        return 'stripe';
    }

    /**
     * Stripe only accepts a trial at checkout if it ends at least 48 hours later.
     */
    private const MINIMUM_TRIAL_HOURS = 48;

    public function isConfigured(): bool
    {
        return filled(config('cashier.secret'))
            && (filled(config('rappelo.billing.product')) || filled(config('rappelo.billing.price')));
    }

    /**
     * Active monthly and yearly prices of the Stripe product, cached for ten minutes.
     * Free prices (such as a 0 € trial price) are left out.
     */
    public function plans(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $product = config('rappelo.billing.product');
        $cacheKey = 'billing.stripe.plans.'.($product ?: config('rappelo.billing.price'));

        /** @var list<array{id: string, interval: string, amount: int, currency: string}>|null $cached */
        $cached = Cache::get($cacheKey);

        if ($cached === null) {
            try {
                $cached = $this->fetchPlans($product);
            } catch (ApiErrorException $exception) {
                report($exception);

                return [];
            }

            if ($cached !== []) {
                Cache::put($cacheKey, $cached, now()->addMinutes(10));
            }
        }

        return array_map(
            fn (array $plan): Plan => new Plan($plan['id'], $plan['interval'], $plan['amount'], $plan['currency']),
            $cached,
        );
    }

    public function checkoutUrl(Company $company, Plan $plan, string $successUrl, string $cancelUrl): string
    {
        $company->createOrGetStripeCustomer();

        $subscription = $company->newSubscription(self::SUBSCRIPTION, $plan->id);

        if ($company->status === CompanyStatus::Trialing
            && $company->trial_ends_at?->isAfter(now()->addHours(self::MINIMUM_TRIAL_HOURS))) {
            $subscription->trialUntil($company->trial_ends_at);
        }

        return $subscription
            ->checkout([
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'locale' => app()->getLocale(),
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
        try {
            $company->subscription(self::SUBSCRIPTION)?->cancel();
        } catch (ApiErrorException $exception) {
            throw new BillingFailed($exception->getMessage(), previous: $exception);
        }
    }

    /**
     * Asks Stripe rather than our copy, which may miss a subscription taken a moment ago.
     */
    public function cancelNow(Company $company): void
    {
        if (! $company->hasStripeId()) {
            return;
        }

        try {
            $subscriptions = Cashier::stripe()->subscriptions->all(['customer' => $company->stripe_id, 'limit' => 100])->data;

            foreach ($subscriptions as $subscription) {
                if (in_array($subscription->status, [StripeSubscription::STATUS_CANCELED, StripeSubscription::STATUS_INCOMPLETE_EXPIRED], true)) {
                    continue;
                }

                Cashier::stripe()->subscriptions->cancel($subscription->id);
                Subscription::query()->where('stripe_id', $subscription->id)->first()?->markAsCanceled();
            }
        } catch (ApiErrorException $exception) {
            if ($exception->getStripeCode() !== 'resource_missing') {
                throw new BillingFailed($exception->getMessage(), previous: $exception);
            }
        }

        $company->unsetRelation('subscriptions');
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
        $subscription = $company->subscription(self::SUBSCRIPTION) ?? $this->importSubscription($company);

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
        $trialEndsAt = $subscription->onTrial() ? CarbonImmutable::instance($subscription->trial_ends_at) : null;
        $status = fn (SubscriptionState $state, ?CarbonImmutable $endsAt = null): SubscriptionStatus => new SubscriptionStatus($state, $endsAt, $trialEndsAt, $subscription->stripe_price);

        return match (true) {
            $subscription->ended() => $status(SubscriptionState::Ended, $endsAt),
            // Before "cancelling": cancelling an unpaid period does not make it paid.
            $subscription->pastDue(), $subscription->stripe_status === 'unpaid' => $status(SubscriptionState::PastDue),
            $subscription->onGracePeriod() => $status(SubscriptionState::Cancelling, $endsAt),
            $subscription->active() => $status(SubscriptionState::Active),
            default => $status(SubscriptionState::None),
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
                    hostedInvoiceUrl: $stripe->hosted_invoice_url,
                    buyerName: $stripe->customer_name,
                    buyerVatNumber: $this->vatNumber($stripe->customer_tax_ids ?? []),
                    buyerAddress: $stripe->customer_address === null ? null : [
                        'line1' => $stripe->customer_address->line1,
                        'line2' => $stripe->customer_address->line2,
                        'postcode' => $stripe->customer_address->postal_code,
                        'city' => $stripe->customer_address->city,
                        'country' => $stripe->customer_address->country,
                    ],
                );
            })
            ->all();

        return array_values($invoices);
    }

    /**
     * Copy a subscription made at checkout that no webhook has reported yet (for
     * example in local development without the Stripe CLI), the way Cashier's
     * webhook handler does.
     */
    private function importSubscription(Company $company): ?Subscription
    {
        if (! $company->hasStripeId()) {
            return null;
        }

        try {
            $stripeSubscriptions = Cashier::stripe()->subscriptions->all(['customer' => $company->stripe_id, 'status' => 'all', 'limit' => 10])->data;
        } catch (ApiErrorException $exception) {
            report($exception);

            return null;
        }

        $data = collect($stripeSubscriptions)
            ->first(fn (StripeSubscription $candidate): bool => in_array($candidate->status, ['trialing', 'active', 'past_due', 'unpaid'], true));

        if ($data === null) {
            return null;
        }

        $items = $data->items->data;
        $isSinglePrice = count($items) === 1;

        $subscription = Subscription::query()->updateOrCreate(['stripe_id' => $data->id], [
            $company->getForeignKey() => $company->getKey(),
            'type' => self::SUBSCRIPTION,
            'stripe_status' => $data->status,
            'stripe_price' => $isSinglePrice ? $items[0]->price->id : null,
            'quantity' => $isSinglePrice ? $items[0]->quantity : null,
            'trial_ends_at' => $data->trial_end ? CarbonImmutable::createFromTimestamp($data->trial_end) : null,
            'ends_at' => null,
        ]);

        foreach ($items as $item) {
            $subscription->items()->updateOrCreate(['stripe_id' => $item->id], [
                'stripe_product' => is_string($item->price->product) ? $item->price->product : $item->price->product->id,
                'stripe_price' => $item->price->id,
                'quantity' => $item->quantity,
            ]);
        }

        $company->unsetRelation('subscriptions');

        return $company->subscription(self::SUBSCRIPTION);
    }

    /**
     * One plan per interval: the product's default price wins, then the configured
     * price, then the most recent one.
     *
     * @return list<array{id: string, interval: string, amount: int, currency: string}>
     */
    private function fetchPlans(?string $product): array
    {
        $prices = filled($product)
            ? Cashier::stripe()->prices->all(['product' => $product, 'active' => true, 'type' => 'recurring', 'limit' => 100, 'expand' => ['data.product']])->data
            : [Cashier::stripe()->prices->retrieve((string) config('rappelo.billing.price'), ['expand' => ['product']])];

        $preferred = array_filter([
            is_object($prices[0]->product ?? null) ? $prices[0]->product->default_price : null,
            config('rappelo.billing.price'),
        ]);

        $byInterval = [];

        foreach ($prices as $price) {
            if (! $this->isPaidPlan($price)) {
                continue;
            }

            $interval = $price->recurring->interval;
            $current = $byInterval[$interval] ?? null;

            if ($current === null || (in_array($price->id, $preferred, true) && ! in_array($current['id'], $preferred, true))) {
                $byInterval[$interval] = [
                    'id' => $price->id,
                    'interval' => $interval,
                    'amount' => (int) $price->unit_amount,
                    'currency' => (string) $price->currency,
                ];
            }
        }

        return array_values(array_filter([$byInterval[Plan::MONTH] ?? null, $byInterval[Plan::YEAR] ?? null]));
    }

    private function isPaidPlan(Price $price): bool
    {
        return $price->active
            && $price->recurring !== null
            && $price->recurring->interval_count === 1
            && in_array($price->recurring->interval, [Plan::MONTH, Plan::YEAR], true)
            && (int) $price->unit_amount > 0;
    }

    /**
     * The EU VAT number the artisan gave at checkout, if any.
     *
     * @param  iterable<object>  $taxIds
     */
    private function vatNumber(iterable $taxIds): ?string
    {
        foreach ($taxIds as $taxId) {
            if (($taxId->type ?? null) === 'eu_vat' && filled($taxId->value ?? null)) {
                return strtoupper(str_replace([' ', '.'], '', (string) $taxId->value));
            }
        }

        return null;
    }
}
