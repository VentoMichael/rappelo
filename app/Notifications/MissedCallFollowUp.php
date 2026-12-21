<?php

namespace App\Notifications;

use App\Models\Call;
use App\Models\Company;
use App\Notifications\Messages\SmsMessage;

/**
 * The SMS the caller receives right after an unanswered call.
 */
class MissedCallFollowUp extends CompanyNotification
{
    public function __construct(public Call $call) {}

    public function company(): Company
    {
        return $this->call->company;
    }

    protected function channels(object $notifiable): array
    {
        return ['sms'];
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            $this->company(),
            'customer_missed_call',
            $this->company()->missedCallSms($this->call->formUrl()),
        );
    }
}
