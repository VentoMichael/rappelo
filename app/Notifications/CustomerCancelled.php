<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Lead;
use App\Notifications\Messages\RappeloMail;
use App\Notifications\Messages\SmsMessage;
use App\Support\MagicLink;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushMessage;

class CustomerCancelled extends ArtisanNotification
{
    public function __construct(public Appointment $appointment) {}

    public function origin(): Lead
    {
        return $this->appointment->lead;
    }

    private function text(): string
    {
        return __(':customer a annulé le rendez-vous du :slot. Ce moment est de nouveau libre.', [
            'customer' => $this->origin()->customer->name,
            'slot' => lcfirst($this->appointment->label()),
        ]);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms('artisan_customer_cancelled', __('Rappelo : :text :url', ['text' => $this->text(), 'url' => MagicLink::forLead($this->origin())]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('danger')
            ->subject(__('Rendez-vous annulé par le client : :customer', ['customer' => $this->origin()->customer->name]))
            ->line($this->text())
            ->action(__('Voir la demande'), MagicLink::forLead($this->origin()));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return $this->pushMessage(
            __('Rendez-vous annulé'),
            $this->text(),
            route('app.leads.show', $this->origin()),
            "lead-{$this->origin()->id}",
        );
    }
}
