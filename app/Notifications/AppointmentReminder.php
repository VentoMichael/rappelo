<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentReminder extends ClientNotification
{
    public function __construct(public Appointment $appointment) {}

    public function origin(): Lead
    {
        return $this->appointment->lead;
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms(
            'customer_appointment_reminder',
            __('Rappel : :company passe chez vous :slot. Confirmer ou déplacer : :url', [
                'company' => $this->company()->name,
                'slot' => lcfirst($this->appointment->label()),
                'url' => $this->appointment->lead->trackingUrl(),
            ]),
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->mailFromCompany(__('Rappel de votre rendez-vous – :company', ['company' => $this->company()->name]))
            ->line(__(':company passe chez vous :', ['company' => $this->company()->name]))
            ->highlight($this->appointment->label())
            ->action(__('Confirmer ou déplacer'), $this->appointment->lead->trackingUrl());
    }
}
