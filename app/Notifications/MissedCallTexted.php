<?php

namespace App\Notifications;

use App\Models\Call;
use App\Notifications\Messages\RappeloMail;
use App\Notifications\Messages\SmsMessage;
use App\Support\PhoneNumber;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushMessage;

class MissedCallTexted extends ArtisanNotification
{
    public function __construct(public Call $call) {}

    public function origin(): Call
    {
        return $this->call;
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms(
            'artisan_missed_call_texted',
            __('Rappelo : appel manqué de :phone, SMS envoyé. Vous serez prévenu dès que la demande arrive.', ['phone' => PhoneNumber::format($this->call->from_number)]),
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('brand')
            ->subject(__('Appel manqué de :phone – SMS envoyé', ['phone' => PhoneNumber::format($this->call->from_number)]))
            ->line(__('Vous avez manqué un appel du :phone.', ['phone' => PhoneNumber::format($this->call->from_number)]))
            ->line(__('Le client a reçu un SMS avec le lien vers votre formulaire. Vous serez prévenu dès qu\'il l\'aura rempli.'))
            ->action(__('Ouvrir Rappelo'), route('app.leads'));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return $this->pushMessage(
            __('Appel manqué'),
            __(':phone a reçu le SMS avec votre formulaire.', ['phone' => PhoneNumber::format($this->call->from_number)]),
            route('app.leads'),
            "call-{$this->call->id}",
        );
    }
}
