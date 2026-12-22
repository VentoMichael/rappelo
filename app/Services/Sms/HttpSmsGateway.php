<?php

namespace App\Services\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * What every SMS provider reached over HTTP has in common: short timeouts,
 * and one exception for the rest of the app whatever went wrong.
 */
abstract class HttpSmsGateway implements SmsGateway
{
    public function send(string $from, string $to, string $body): string
    {
        try {
            $response = $this->request(Http::connectTimeout(5)->timeout(10), $from, $to, $body);
        } catch (ConnectionException $exception) {
            throw new SmsFailed("{$this->name()} unreachable: {$exception->getMessage()}", previous: $exception);
        }

        $error = $this->error($response);

        if ($error !== null) {
            throw new SmsFailed("{$this->name()} refused the SMS: {$error}");
        }

        return $this->messageId($response);
    }

    abstract protected function name(): string;

    /**
     * @throws ConnectionException
     */
    abstract protected function request(PendingRequest $http, string $from, string $to, string $body): Response;

    abstract protected function messageId(Response $response): string;

    /**
     * Why the provider refused the SMS, or null when it accepted it.
     */
    protected function error(Response $response): ?string
    {
        return $response->failed() ? (string) $response->json('message', "HTTP {$response->status()}") : null;
    }
}
