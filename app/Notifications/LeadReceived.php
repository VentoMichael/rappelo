<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Immediate acknowledgement to the client. E-mail when possible, SMS otherwise.
 */
class LeadReceived extends CompanyNotification
{
    public function __construct(public Lead $lead) {}

    public function company(): Company
    {
        return $this->lead->company;
    }

    protected function channels(object $notifiable): array
    {
        if ($notifiable instanceof Customer && filled($notifiable->email)) {
            return ['mail'];
        }

        return $this->customerChannels($notifiable);
    }

    private function text(): string
    {
        $company = $this->company();

        if ($this->lead->is_urgent) {
            return __('Bien reçu. Pour une urgence, appelez directement :company au :phone.', ['company' => $company->name, 'phone' => $company->formattedPhone()]);
        }

        return __('Bien reçu. :promise', ['promise' => $company->responsePromise()]);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            $this->company(),
            'customer_lead_received',
            __(':company : :text Suivi : :url', ['company' => $this->company()->name, 'text' => $this->text(), 'url' => $this->lead->trackingUrl()]),
            $this->lead,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Demande bien reçue – :company', ['company' => $this->company()->name]))
            ->greeting(__('Bonjour,'))
            ->line($this->text())
            ->action(__('Suivre ma demande'), $this->lead->trackingUrl())
            ->line(__('En cas de danger immédiat : 112.'))
            ->salutation($this->company()->name);
    }
}
