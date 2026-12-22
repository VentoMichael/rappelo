<?php

namespace App\Services\Sms;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

class TwilioSmsGateway extends HttpSmsGateway
{
    public function __construct(
        private readonly string $accountSid,
        #[SensitiveParameter] private readonly string $authToken,
    ) {}

    protected function name(): string
    {
        return 'Twilio';
    }

    protected function request(PendingRequest $http, string $from, string $to, string $body): Response
    {
        return $http->asForm()
            ->withBasicAuth($this->accountSid, $this->authToken)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", [
                'From' => $from,
                'To' => $to,
                'Body' => $body,
            ]);
    }

    protected function messageId(Response $response): string
    {
        return (string) $response->json('sid');
    }
}
