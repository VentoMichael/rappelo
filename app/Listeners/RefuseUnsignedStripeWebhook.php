<?php

namespace App\Listeners;

use Laravel\Cashier\Events\WebhookReceived;

/**
 * Without a webhook secret, Cashier accepts any request as coming from Stripe.
 * Handy while developing, never in production.
 */
class RefuseUnsignedStripeWebhook
{
    public function handle(WebhookReceived $event): void
    {
        abort_if(app()->isProduction() && blank(config('cashier.webhook.secret')), 403, 'STRIPE_WEBHOOK_SECRET is not configured.');
    }
}
