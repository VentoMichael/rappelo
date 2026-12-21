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
            $this->isReminder => __('RAPPEL URGENT'),
            $lead->is_urgent => __('URGENT'),
            default => __('Nouvelle demande'),
        };

        $body = __(':prefix : :title, :customer (:phone). « :description » Répondre : :url', [
            'prefix' => $prefix,
            'title' => $lead->title(),
            'customer' => $lead->customer->name,
            'phone' => PhoneNumber::format($lead->customer->phone),
            'description' => Str::limit($lead->description, 80),
            'url' => MagicLink::forLead($lead),
        ]);

        return new SmsMessage($this->company(), 'artisan_new_lead', $body, $lead);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lead = $this->lead;
        $replace = ['title' => $lead->title(), 'customer' => $lead->customer->name];
        $subject = $lead->is_urgent
            ? __('[URGENT] Nouvelle demande : :title – :customer', $replace)
            : __('Nouvelle demande : :title – :customer', $replace);

        return (new MailMessage)
            ->subject($subject)
            ->greeting(__('Nouvelle demande'))
            ->line('**'.$lead->customer->name.'** – '.PhoneNumber::format($lead->customer->phone).' – '.($lead->customer->postcode ?? ''))
            ->line($lead->description)
            ->line(__(':count photo(s) jointe(s).', ['count' => $lead->photos->count()]))
            ->action(__('Voir et répondre'), MagicLink::forLead($lead))
            ->line(__('Ce lien vous connecte directement, sans mot de passe. Il expire dans :hours heures.', ['hours' => config('rappelo.magic_link_hours')]));
    }
}
