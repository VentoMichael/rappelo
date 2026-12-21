<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Company;
use App\Notifications\Messages\SmsMessage;
use App\Support\MagicLink;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the artisan the client picked a slot.
 */
class AppointmentBooked extends CompanyNotification
{
    public function __construct(public Appointment $appointment) {}

    public function company(): Company
    {
        return $this->appointment->company;
    }

    protected function channels(object $notifiable): array
    {
        return $this->artisanChannels();
    }

    private function text(): string
    {
        return sprintf('%s a choisi le créneau du %s.', $this->appointment->lead->customer->name, lcfirst($this->appointment->label()));
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->company(), 'artisan_appointment_booked', 'Rappelo : '.$this->text().' '.MagicLink::forLead($this->appointment->lead), $this->appointment->lead);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Rendez-vous confirmé : '.$this->appointment->lead->customer->name)
            ->line($this->text())
            ->action('Voir la demande', MagicLink::forLead($this->appointment->lead));
    }
}
