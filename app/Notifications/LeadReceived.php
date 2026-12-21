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
            return sprintf('Bien reçu. Pour une urgence, appelez directement %s au %s.', $company->name, $company->formattedPhone());
        }

        return 'Bien reçu. '.$company->responsePromise();
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            $this->company(),
            'customer_lead_received',
            $this->company()->name.' : '.$this->text().' Suivi : '.$this->lead->trackingUrl(),
            $this->lead,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Demande bien reçue – '.$this->company()->name)
            ->greeting('Bonjour,')
            ->line($this->text())
            ->action('Suivre ma demande', $this->lead->trackingUrl())
            ->line('En cas de danger immédiat : 112.')
            ->salutation($this->company()->name);
    }
}
