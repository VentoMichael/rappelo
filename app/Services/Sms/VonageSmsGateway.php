<?php

namespace App\Services\Sms;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Its trial account sends our own texts to verified numbers.
 */
class VonageSmsGateway extends HttpSmsGateway
{
    public function __construct(
        private readonly string $key,
        #[SensitiveParameter] private readonly string $secret,
    ) {}

    protected function name(): string
    {
        return 'Vonage';
    }

    protected function request(PendingRequest $http, string $from, string $to, string $body): Response
    {
        return $http->asForm()
            ->withBasicAuth($this->key, $this->secret)
            ->post('https://rest.nexmo.com/sms/json', [
                'from' => ltrim($from, '+'),
                'to' => ltrim($to, '+'),
                'text' => $body,
                'type' => 'unicode',
            ]);
    }

    protected function messageId(Response $response): string
    {
        return (string) $response->json('messages.0.message-id');
    }

    /**
     * Vonage reports a refusal per message: any status other than "0".
     */
    protected function error(Response $response): ?string
    {
        $status = $response->json('messages.0.status');

        return match (true) {
            $response->failed() => parent::error($response),
            (string) $status === '0' => null,
            default => (string) $response->json('messages.0.error-text', "status {$status}"),
        };
    }
}
