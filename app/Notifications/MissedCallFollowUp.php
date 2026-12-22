<?php

namespace App\Notifications;

use App\Models\Call;
use App\Notifications\Messages\SmsMessage;

/**
 * The SMS the caller receives right after an unanswered call.
 */
class MissedCallFollowUp extends ClientNotification
{
    public function __construct(public Call $call) {}

    public function origin(): Call
    {
        return $this->call;
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->sms(
            'customer_missed_call',
            $this->company()->missedCallSms($this->call->formUrl()),
        );
    }
}
