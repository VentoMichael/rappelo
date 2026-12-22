<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentCancelled extends ClientNotification
{
    public function __construct(public Appointment $appointment) {}

    public function origin(): Lead
    {
        return $this->appointment->lead;
    }

    private function text(): string
    {
        return __(':company a dû annuler le rendez-vous du :slot. Nous revenons vers vous rapidement pour en fixer un autre, ou appelez le :phone.', [
            'company' => $this->company()->name,
            'slot' => lcfirst($this->appointment->label()),
            'phone' => $this->company()->formattedPhone(),
        ]);
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms('customer_appointment_cancelled', $this->text());
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->mailFromCompany(__('Rendez-vous annulé – :company', ['company' => $this->company()->name]))
            ->tone('danger')
            ->line($this->text());
    }
}
