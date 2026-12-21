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
            ? 'Appel manqué d\'un numéro masqué. Impossible d\'envoyer un SMS.'
            : 'Appel manqué du '.PhoneNumber::format($this->call->from_number).'. Pas de SMS envoyé : à rappeler.';
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->company(), 'artisan_missed_call_no_sms', 'Rappelo : '.$this->summary());
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Appel manqué à rappeler')
            ->line($this->summary())
            ->action('Ouvrir Rappelo', route('app.leads'));
    }
}
