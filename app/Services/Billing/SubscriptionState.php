<?php

namespace App\Services\Billing;

enum SubscriptionState: string
{
    /** No subscription yet (free trial, or never paid). */
    case None = 'none';
    case Active = 'active';
    /** Cancelled by the artisan, still running until the end of the paid period. */
    case Cancelling = 'cancelling';
    case PastDue = 'past_due';
    case Ended = 'ended';
}
