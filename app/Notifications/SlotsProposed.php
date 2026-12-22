<?php

namespace App\Notifications;

use App\Models\Lead;
use App\Models\SlotProposal;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class SlotsProposed extends ClientNotification
{
    public function __construct(public Lead $lead) {}

    public function origin(): Lead
    {
        return $this->lead;
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms(
            'customer_slots_proposed',
            __(':company vous propose un rendez-vous. Choisissez votre créneau ici : :url', ['company' => $this->company()->name, 'url' => $this->lead->trackingUrl()]),
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->mailFromCompany(__('Choisissez votre rendez-vous – :company', ['company' => $this->company()->name]))
            ->line(__(':company vous propose les créneaux suivants :', ['company' => $this->company()->name]))
            ->highlight(...$this->lead->slotProposals->map(fn (SlotProposal $slot): string => $slot->label())->values()->all())
            ->action(__('Choisir mon créneau'), $this->lead->trackingUrl());
    }
}
