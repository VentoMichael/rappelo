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
        return __(':customer a choisi le créneau du :slot.', [
            'customer' => $this->appointment->lead->customer->name,
            'slot' => lcfirst($this->appointment->label()),
        ]);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->company(), 'artisan_appointment_booked', __('Rappelo : :text :url', ['text' => $this->text(), 'url' => MagicLink::forLead($this->appointment->lead)]), $this->appointment->lead);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Rendez-vous confirmé : :customer', ['customer' => $this->appointment->lead->customer->name]))
            ->line($this->text())
            ->action(__('Voir la demande'), MagicLink::forLead($this->appointment->lead));
    }
}
