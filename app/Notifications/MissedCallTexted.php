<?php

namespace App\Notifications;

use App\Models\Call;
use App\Models\Company;
use App\Notifications\Messages\SmsMessage;
use App\Support\PhoneNumber;
use Illuminate\Notifications\Messages\MailMessage;

class MissedCallTexted extends CompanyNotification
{
    public function __construct(public Call $call) {}

    public function company(): Company
    {
        return $this->call->company;
    }

    protected function channels(object $notifiable): array
    {
        return $this->artisanChannels();
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            $this->company(),
            'artisan_missed_call_texted',
            __('Rappelo : appel manqué de :phone, SMS envoyé. Vous serez prévenu dès que la demande arrive.', ['phone' => PhoneNumber::format($this->call->from_number)]),
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Appel manqué de :phone – SMS envoyé', ['phone' => PhoneNumber::format($this->call->from_number)]))
            ->line(__('Vous avez manqué un appel du :phone.', ['phone' => PhoneNumber::format($this->call->from_number)]))
            ->line(__('Le client a reçu un SMS avec le lien vers votre formulaire. Vous serez prévenu dès qu\'il l\'aura rempli.'))
            ->action(__('Ouvrir Rappelo'), route('app.leads'));
    }
}
