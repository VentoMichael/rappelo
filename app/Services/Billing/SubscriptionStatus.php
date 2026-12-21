<?php

namespace App\Services\Billing;

use Carbon\CarbonImmutable;

class SubscriptionStatus
{
    public function __construct(
        public readonly SubscriptionState $state,
        public readonly ?CarbonImmutable $endsAt = null,
        public readonly ?CarbonImmutable $trialEndsAt = null,
        public readonly ?string $planId = null,
    ) {}

    public function onTrial(): bool
    {
        return $this->trialEndsAt?->isFuture() ?? false;
    }
}
