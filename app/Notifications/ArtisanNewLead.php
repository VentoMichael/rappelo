<?php

namespace App\Notifications;

use App\Models\Lead;
use App\Notifications\Messages\RappeloMail;
use App\Notifications\Messages\SmsMessage;
use App\Support\MagicLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushMessage;

class ArtisanNewLead extends ArtisanNotification
{
    public function __construct(public Lead $lead, public bool $isReminder = false) {}

    public function origin(): Lead
    {
        return $this->lead;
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
            'phone' => $lead->customer->contact(),
            'description' => Str::limit($lead->description, 80),
            'url' => MagicLink::forLead($lead),
        ]);

        return $this->sms('artisan_new_lead', $body);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lead = $this->lead;
        $replace = ['title' => $lead->title(), 'customer' => $lead->customer->name];
        $subject = $lead->is_urgent
            ? __('[URGENT] Nouvelle demande : :title – :customer', $replace)
            : __('Nouvelle demande : :title – :customer', $replace);

        return (new RappeloMail)
            ->subject($subject)
            ->tone($lead->is_urgent ? 'danger' : 'brand')
            ->headline(($lead->is_urgent ? __('Urgent : :title', $replace) : $lead->title()))
            ->line($lead->description)
            ->lineIf($lead->photos->isNotEmpty(), __(':count photo(s) jointe(s).', ['count' => $lead->photos->count()]))
            ->highlight($lead->customer->name, $lead->customer->contact(), trim($lead->customer->address.' '.$lead->customer->postcode))
            ->action(__('Voir et répondre'), MagicLink::forLead($lead))
            ->line(__('Ce lien vous connecte directement, sans mot de passe. Il expire dans :hours heures.', ['hours' => config('rappelo.magic_link_hours')]));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $lead = $this->lead;
        $title = match (true) {
            $this->isReminder => __('Rappel urgent : :title', ['title' => $lead->title()]),
            $lead->is_urgent => __('Urgent : :title', ['title' => $lead->title()]),
            default => __('Nouvelle demande : :title', ['title' => $lead->title()]),
        };

        return $this->pushMessage(
            $title,
            $lead->customer->name.' – '.Str::limit($lead->description, 120),
            route('app.leads.show', $lead),
            "lead-{$lead->id}",
            $lead->is_urgent,
        );
    }
}
