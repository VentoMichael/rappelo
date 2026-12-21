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
        return $this->lead->customer->name.' souhaite déplacer son rendez-vous. Proposez-lui de nouveaux créneaux.';
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->company(), 'artisan_reschedule_requested', 'Rappelo : '.$this->text().' '.MagicLink::forLead($this->lead), $this->lead);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Rendez-vous à déplacer : '.$this->lead->customer->name)
            ->line($this->text())
            ->action('Proposer des créneaux', MagicLink::forLead($this->lead));
    }
}
