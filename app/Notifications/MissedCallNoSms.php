<?php

namespace App\Notifications;

use App\Models\Call;
use App\Notifications\Messages\RappeloMail;
use App\Notifications\Messages\SmsMessage;
use App\Support\PhoneNumber;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * The caller could not be texted (landline, hidden or foreign number,
 * quota reached): the artisan has to call back.
 */
class MissedCallNoSms extends ArtisanNotification
{
    public function __construct(public Call $call) {}

    public function origin(): Call
    {
        return $this->call;
    }

    private function summary(): string
    {
        return $this->call->from_number === null
            ? __('Appel manqué d\'un numéro masqué. Impossible d\'envoyer un SMS.')
            : __('Appel manqué du :phone. Pas de SMS envoyé : à rappeler.', ['phone' => PhoneNumber::format($this->call->from_number)]);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms('artisan_missed_call_no_sms', __('Rappelo : :text', ['text' => $this->summary()]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('warning')
            ->subject(__('Appel manqué à rappeler'))
            ->line($this->summary())
            ->action(__('Ouvrir Rappelo'), route('app.leads'));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return $this->pushMessage(
            __('Appel manqué à rappeler'),
            $this->summary(),
            route('app.leads'),
            "call-{$this->call->id}",
        );
    }
}
