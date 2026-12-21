<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Company;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentCancelled extends CompanyNotification
{
    public function __construct(public Appointment $appointment) {}

    public function company(): Company
    {
        return $this->appointment->company;
    }

    protected function channels(object $notifiable): array
    {
        return $this->customerChannels($notifiable);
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
        return new SmsMessage($this->company(), 'customer_appointment_cancelled', $this->text(), $this->appointment->lead);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Rendez-vous annulé – :company', ['company' => $this->company()->name]))
            ->line($this->text())
            ->salutation($this->company()->name);
    }
}
