<?php

namespace App\Notifications\Billing;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * E-mails about the artisan's own subscription. Unlike the messages sent to
 * their clients, these go out whatever the artisan's status.
 */
abstract class BillingMail extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    /**
     * Sent by the artisan to themselves from the test page.
     */
    public bool $isTest = false;

    public function __construct(public Company $company) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }
}
