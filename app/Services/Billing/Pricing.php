<?php

namespace App\Services\Billing;

/**
 * The plans shown to artisans: the provider's prices when it answers,
 * otherwise the monthly price from the config, so pages never break.
 */
class Pricing
{
    public function __construct(private BillingProvider $billing) {}

    /**
     * @return list<Plan> The monthly plan first, then the yearly one.
     */
    public function plans(): array
    {
        $plans = $this->billing->isConfigured() ? $this->billing->plans() : [];

        if ($plans === []) {
            return [new Plan('config', Plan::MONTH, (int) round((float) config('rappelo.billing.monthly_price') * 100))];
        }

        return $plans;
    }

    public function monthly(): Plan
    {
        $plans = $this->plans();

        foreach ($plans as $plan) {
            if (! $plan->isYearly()) {
                return $plan;
            }
        }

        return $plans[0];
    }

    public function yearly(): ?Plan
    {
        foreach ($this->plans() as $plan) {
            if ($plan->isYearly()) {
                return $plan;
            }
        }

        return null;
    }

    public function find(string $id): ?Plan
    {
        foreach ($this->billing->plans() as $plan) {
            if ($plan->id === $id) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * Free trial length in whole months, for marketing copy.
     */
    public static function trialMonths(): int
    {
        return max(1, (int) round((int) config('rappelo.trial_days') / 30));
    }
}
