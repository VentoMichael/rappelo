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

    public function __construct(public Company $company) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }
}
