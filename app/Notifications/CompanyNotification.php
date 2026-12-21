<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Base for every message Rappelo sends on behalf of an artisan.
 * A suspended or cancelled artisan sends nothing at all.
 */
abstract class CompanyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract public function company(): Company;

    /**
     * Channels used while the artisan is operational.
     *
     * @return list<string>
     */
    abstract protected function channels(object $notifiable): array;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (! $this->company()->isOperational()) {
            return [];
        }

        return $this->channels($notifiable);
    }

    /**
     * Channels the artisan chose in their settings.
     *
     * @return list<string>
     */
    protected function artisanChannels(): array
    {
        $company = $this->company();

        return array_values(array_filter([
            $company->notify_via_sms ? 'sms' : null,
            $company->notify_via_mail ? 'mail' : null,
        ]));
    }

    /**
     * @return list<string>
     */
    protected function customerChannels(object $notifiable): array
    {
        return $notifiable instanceof Customer ? $notifiable->preferredChannels() : ['sms'];
    }
}
