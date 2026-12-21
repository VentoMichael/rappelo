<?php

namespace App\Notifications;

use App\Models\Call;
use App\Models\Company;
use App\Notifications\Messages\SmsMessage;
use App\Support\PhoneNumber;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The caller could not be texted (landline, hidden or foreign number,
 * quota reached): the artisan has to call back.
 */
class MissedCallNoSms extends CompanyNotification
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

    private function summary(): string
    {
        return $this->call->from_number === null
            ? __('Appel manqué d\'un numéro masqué. Impossible d\'envoyer un SMS.')
            : __('Appel manqué du :phone. Pas de SMS envoyé : à rappeler.', ['phone' => PhoneNumber::format($this->call->from_number)]);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->company(), 'artisan_missed_call_no_sms', __('Rappelo : :text', ['text' => $this->summary()]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Appel manqué à rappeler'))
            ->line($this->summary())
            ->action(__('Ouvrir Rappelo'), route('app.leads'));
    }
}
