<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class SlotsProposed extends CompanyNotification
{
    public function __construct(public Lead $lead) {}

    public function company(): Company
    {
        return $this->lead->company;
    }

    protected function channels(object $notifiable): array
    {
        return $this->customerChannels($notifiable);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            $this->company(),
            'customer_slots_proposed',
            __(':company vous propose un rendez-vous. Choisissez votre créneau ici : :url', ['company' => $this->company()->name, 'url' => $this->lead->trackingUrl()]),
            $this->lead,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('Choisissez votre rendez-vous – :company', ['company' => $this->company()->name]))
            ->greeting(__('Bonjour,'))
            ->line(__(':company vous propose les créneaux suivants :', ['company' => $this->company()->name]));

        foreach ($this->lead->slotProposals as $slot) {
            $mail->line('• '.$slot->label());
        }

        return $mail
            ->action(__('Choisir mon créneau'), $this->lead->trackingUrl())
            ->salutation($this->company()->name);
    }
}
