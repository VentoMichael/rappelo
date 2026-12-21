<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Company;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentConfirmed extends CompanyNotification
{
    public function __construct(public Appointment $appointment) {}

    public function company(): Company
    {
        return $this->appointment->company;
    }

    protected function channels(object $notifiable): array
    {
        return $this->customerChannels($notifiable);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            $this->company(),
            'customer_appointment_confirmed',
            __(':company : rendez-vous confirmé le :slot. Vous recevrez un rappel la veille. Détails : :url', [
                'company' => $this->company()->name,
                'slot' => lcfirst($this->appointment->label()),
                'url' => $this->appointment->lead->trackingUrl(),
            ]),
            $this->appointment->lead,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Rendez-vous confirmé – :company', ['company' => $this->company()->name]))
            ->greeting(__('Bonjour,'))
            ->line(__('Votre rendez-vous est confirmé : :slot.', ['slot' => lcfirst($this->appointment->label())]))
            ->action(__('Voir ou déplacer'), $this->appointment->lead->trackingUrl())
            ->salutation($this->company()->name);
    }
}
