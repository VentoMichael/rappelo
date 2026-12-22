<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Lead;
use App\Notifications\Messages\RappeloMail;
use App\Notifications\Messages\SmsMessage;
use App\Support\MagicLink;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Tells the artisan the client picked a slot.
 */
class AppointmentBooked extends ArtisanNotification
{
    public function __construct(public Appointment $appointment) {}

    public function origin(): Lead
    {
        return $this->appointment->lead;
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
        return $this->sms('artisan_appointment_booked', __('Rappelo : :text :url', ['text' => $this->text(), 'url' => MagicLink::forLead($this->appointment->lead)]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('success')
            ->subject(__('Rendez-vous confirmé : :customer', ['customer' => $this->appointment->lead->customer->name]))
            ->line(__(':customer a choisi ce moment :', ['customer' => $this->appointment->lead->customer->name]))
            ->highlight($this->appointment->label(), $this->appointment->lead->title())
            ->action(__('Voir la demande'), MagicLink::forLead($this->appointment->lead));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return $this->pushMessage(
            __('Rendez-vous confirmé'),
            $this->text(),
            route('app.leads.show', $this->appointment->lead),
            "lead-{$this->appointment->lead_id}",
        );
    }
}
