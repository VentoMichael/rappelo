<?php

namespace App\Notifications;

use App\Models\Lead;
use App\Notifications\Messages\RappeloMail;
use App\Notifications\Messages\SmsMessage;
use App\Support\MagicLink;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushMessage;

class RescheduleRequested extends ArtisanNotification
{
    public function __construct(public Lead $lead, public bool $isOutOfSlots = false) {}

    public function origin(): Lead
    {
        return $this->lead;
    }

    private function text(): string
    {
        if ($this->isOutOfSlots) {
            return __('Les créneaux proposés à :customer ne sont plus libres. Proposez-lui-en d\'autres.', ['customer' => $this->lead->customer->name]);
        }

        return __(':customer souhaite déplacer son rendez-vous. Proposez-lui de nouveaux créneaux.', ['customer' => $this->lead->customer->name]);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms('artisan_reschedule_requested', __('Rappelo : :text :url', ['text' => $this->text(), 'url' => MagicLink::forLead($this->lead)]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('warning')
            ->subject($this->isOutOfSlots
                ? __('Créneaux à proposer : :customer', ['customer' => $this->lead->customer->name])
                : __('Rendez-vous à déplacer : :customer', ['customer' => $this->lead->customer->name]))
            ->line($this->text())
            ->action(__('Proposer des créneaux'), MagicLink::forLead($this->lead));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return $this->pushMessage(
            $this->isOutOfSlots ? __('Créneaux à proposer') : __('Rendez-vous à déplacer'),
            $this->text(),
            route('app.leads.show', $this->lead),
            "lead-{$this->lead->id}",
        );
    }
}
