<?php

namespace App\Notifications;

use App\Models\Customer;
use App\Notifications\Messages\RappeloMail;

/**
 * A message to the artisan's client, signed by the artisan.
 */
abstract class ClientNotification extends CompanyNotification
{
    protected function channels(object $notifiable): array
    {
        return $notifiable instanceof Customer ? $notifiable->preferredChannels() : ['sms'];
    }

    protected function mailFromCompany(string $subject): RappeloMail
    {
        return (new RappeloMail)
            ->onBehalfOf($this->company())
            ->subject($subject)
            ->greeting(__('Bonjour,'))
            ->salutation($this->company()->name);
    }
}
