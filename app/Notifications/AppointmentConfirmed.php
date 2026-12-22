<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentConfirmed extends ClientNotification
{
    public function __construct(public Appointment $appointment, public bool $isMoved = false) {}

    public function origin(): Lead
    {
        return $this->appointment->lead;
    }

    public function toSms(object $notifiable): SmsMessage
    {
        $data = ['company' => $this->company()->name, 'slot' => lcfirst($this->appointment->label())];

        return $this->sms('customer_appointment_confirmed', implode(' ', array_filter([
            $this->isMoved
                ? __(':company : rendez-vous déplacé au :slot.', $data)
                : __(':company : rendez-vous confirmé le :slot.', $data),
            $this->appointment->willBeReminded() ? __('Vous recevrez un rappel la veille.') : null,
            __('Détails : :url', ['url' => $this->appointment->lead->trackingUrl()]),
        ])));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = ['company' => $this->company()->name, 'slot' => lcfirst($this->appointment->label())];

        return $this->mailFromCompany($this->isMoved ? __('Rendez-vous déplacé – :company', $data) : __('Rendez-vous confirmé – :company', $data))
            ->tone('success')
            ->line($this->isMoved ? __('Votre rendez-vous est déplacé.') : __('Votre rendez-vous est confirmé.'))
            ->highlight($this->appointment->label())
            ->lineIf($this->appointment->willBeReminded(), __('Vous recevrez un rappel la veille.'))
            ->action(__('Voir ou déplacer'), $this->appointment->lead->trackingUrl());
    }
}
