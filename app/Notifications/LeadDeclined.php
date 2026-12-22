<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class LeadDeclined extends ClientNotification
{
    public function __construct(public Lead $lead) {}

    public function origin(): Lead
    {
        return $this->lead;
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms('customer_lead_declined', implode(' ', array_filter([
            __(':company : :message', ['company' => $this->company()->name, 'message' => $this->lead->decline_message]),
            $this->alternatives() === [] ? null : __('D\'autres artisans peuvent vous aider : :url', ['url' => $this->lead->trackingUrl()]),
        ])));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = $this->mailFromCompany(__('Votre demande – :company', ['company' => $this->company()->name]))
            ->line((string) $this->lead->decline_message);

        return $this->alternatives() === [] ? $mail : $mail
            ->line(__('D\'autres artisans du même métier travaillent près de chez vous :'))
            ->highlight(...$this->alternatives())
            ->action(__('Leur envoyer ma demande'), $this->lead->trackingUrl())
            ->line(__('Votre demande est déjà remplie : rien n\'est envoyé sans votre accord.'));
    }

    /**
     * @return list<string>
     */
    private function alternatives(): array
    {
        return array_values($this->company()->alternativesFor($this->lead)->map(fn (Company $company): string => $company->name)->all());
    }
}
