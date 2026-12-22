<?php

namespace App\Services\Sms;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Sends SMS from an Android phone, with its own SIM card and plan, through the
 * free "SMS Gateway for Android" app (https://sms-gate.app). Meant for tests:
 * the sender is the phone's number, whatever number the artisan has.
 */
class AndroidSmsGateway extends HttpSmsGateway
{
    public function __construct(
        private readonly string $url,
        private readonly string $username,
        #[SensitiveParameter] private readonly string $password,
    ) {}

    protected function name(): string
    {
        return 'SMS Gateway for Android';
    }

    protected function request(PendingRequest $http, string $from, string $to, string $body): Response
    {
        return $http->asJson()
            ->withBasicAuth($this->username, $this->password)
            ->post($this->url, [
                'textMessage' => ['text' => $body],
                'phoneNumbers' => [$to],
            ]);
    }

    protected function messageId(Response $response): string
    {
        return (string) $response->json('id');
    }
}
