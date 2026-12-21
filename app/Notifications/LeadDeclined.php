<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class LeadDeclined extends CompanyNotification
{
    public function __construct(public Lead $lead) {}

    public function company(): Company
    {
        return $this->lead->company;
    }

    protected function channels(object $notifiable): array
    {
        return $this->customerChannels($notifiable);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->company(), 'customer_lead_declined', __(':company : :message', ['company' => $this->company()->name, 'message' => $this->lead->decline_message]), $this->lead);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Votre demande – :company', ['company' => $this->company()->name]))
            ->greeting(__('Bonjour,'))
            ->line((string) $this->lead->decline_message)
            ->salutation($this->company()->name);
    }
}
