<?php

namespace App\Listeners;

use App\Jobs\SyncCompanyBilling;
use App\Models\BillingEvent;
use App\Models\Company;
use Laravel\Cashier\Events\WebhookHandled;

/**
 * Runs after Cashier has updated its subscription tables from a Stripe webhook.
 * Each event is stored once (unique event id), then the artisan is synced.
 */
class RecordBillingEvent
{
    public function handle(WebhookHandled $event): void
    {
        $payload = $event->payload;
        $eventId = $payload['id'] ?? null;

        if (! is_string($eventId)) {
            return;
        }

        $inserted = BillingEvent::query()->insertOrIgnore([
            'provider' => 'stripe',
            'event_id' => $eventId,
            'type' => (string) ($payload['type'] ?? 'unknown'),
            'payload' => json_encode($payload),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            return;
        }

        $customerId = $payload['data']['object']['customer'] ?? null;
        $company = is_string($customerId) ? Company::query()->where('stripe_id', $customerId)->first() : null;

        if ($company !== null) {
            SyncCompanyBilling::dispatch($company);
        }

        BillingEvent::query()->where('event_id', $eventId)->update(['processed_at' => now()]);
    }
}
