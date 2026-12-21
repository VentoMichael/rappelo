<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use App\Support\MagicLink;
use App\Support\PhoneNumber;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

class ArtisanNewLead extends CompanyNotification
{
    public function __construct(public Lead $lead, public bool $isReminder = false) {}

    public function company(): Company
    {
        return $this->lead->company;
    }

    protected function channels(object $notifiable): array
    {
        return $this->artisanChannels();
    }

    public function toSms(object $notifiable): SmsMessage
    {
        $lead = $this->lead;
        $prefix = match (true) {
            $this->isReminder => 'RAPPEL URGENT',
            $lead->is_urgent => 'URGENT',
            default => 'Nouvelle demande',
        };

        $body = sprintf(
            '%s : %s, %s (%s). « %s » Répondre : %s',
            $prefix,
            $lead->title(),
            $lead->customer->name,
            PhoneNumber::format($lead->customer->phone),
            Str::limit($lead->description, 80),
            MagicLink::forLead($lead),
        );

        return new SmsMessage($this->company(), 'artisan_new_lead', $body, $lead);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lead = $this->lead;

        return (new MailMessage)
            ->subject(($lead->is_urgent ? '[URGENT] ' : '').'Nouvelle demande : '.$lead->title().' – '.$lead->customer->name)
            ->greeting('Nouvelle demande')
            ->line('**'.$lead->customer->name.'** – '.PhoneNumber::format($lead->customer->phone).' – '.($lead->customer->postcode ?? ''))
            ->line($lead->description)
            ->line($lead->photos->count().' photo(s) jointe(s).')
            ->action('Voir et répondre', MagicLink::forLead($lead))
            ->line('Ce lien vous connecte directement, sans mot de passe. Il expire dans '.config('rappelo.magic_link_hours').' heures.');
    }
}
