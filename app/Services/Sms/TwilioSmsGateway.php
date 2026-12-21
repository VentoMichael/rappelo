<?php

namespace App\Services\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TwilioSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly string $accountSid,
        private readonly string $authToken,
    ) {}

    public function send(string $from, string $to, string $body): string
    {
        try {
            $response = Http::asForm()
                ->withBasicAuth($this->accountSid, $this->authToken)
                ->timeout(10)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", [
                    'From' => $from,
                    'To' => $to,
                    'Body' => $body,
                ]);
        } catch (ConnectionException $exception) {
            throw new SmsFailed('Twilio unreachable: '.$exception->getMessage(), previous: $exception);
        }

        if ($response->failed()) {
            throw new SmsFailed('Twilio refused the SMS: '.$response->json('message', $response->body()));
        }

        return (string) $response->json('sid');
    }
}
