<?php

namespace App\Services\Billing;

use Carbon\CarbonImmutable;

class SubscriptionStatus
{
    public function __construct(
        public readonly SubscriptionState $state,
        public readonly ?CarbonImmutable $endsAt = null,
    ) {}
}
