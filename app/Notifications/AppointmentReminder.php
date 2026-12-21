<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Company;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentReminder extends CompanyNotification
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
            'customer_appointment_reminder',
            sprintf('Rappel : %s passe chez vous %s. Confirmer ou déplacer : %s', $this->company()->name, lcfirst($this->appointment->label()), $this->appointment->lead->trackingUrl()),
            $this->appointment->lead,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Rappel de votre rendez-vous – '.$this->company()->name)
            ->greeting('Bonjour,')
            ->line($this->company()->name.' passe chez vous '.lcfirst($this->appointment->label()).'.')
            ->action('Confirmer ou déplacer', $this->appointment->lead->trackingUrl())
            ->salutation($this->company()->name);
    }
}
