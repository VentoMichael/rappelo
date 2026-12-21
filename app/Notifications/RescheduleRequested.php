<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use App\Support\MagicLink;
use Illuminate\Notifications\Messages\MailMessage;

class RescheduleRequested extends CompanyNotification
{
    public function __construct(public Lead $lead) {}

    public function company(): Company
    {
        return $this->lead->company;
    }

    protected function channels(object $notifiable): array
    {
        return $this->artisanChannels();
    }

    private function text(): string
    {
        return __(':customer souhaite déplacer son rendez-vous. Proposez-lui de nouveaux créneaux.', ['customer' => $this->lead->customer->name]);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->company(), 'artisan_reschedule_requested', __('Rappelo : :text :url', ['text' => $this->text(), 'url' => MagicLink::forLead($this->lead)]), $this->lead);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Rendez-vous à déplacer : :customer', ['customer' => $this->lead->customer->name]))
            ->line($this->text())
            ->action(__('Proposer des créneaux'), MagicLink::forLead($this->lead));
    }
}
