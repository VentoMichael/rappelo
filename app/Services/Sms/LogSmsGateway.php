<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Demo gateway: writes the SMS to the log instead of sending it.
 */
class LogSmsGateway implements SmsGateway
{
    public function send(string $from, string $to, string $body): string
    {
        Log::info("SMS {$from} → {$to} : {$body}");

        return 'log-'.Str::random(12);
    }
}
