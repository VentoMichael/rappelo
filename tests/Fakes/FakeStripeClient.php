<?php

namespace Tests\Fakes;

use Stripe\HttpClient\ClientInterface;

/**
 * Answers Stripe API calls with canned JSON and records every request.
 */
class FakeStripeClient implements ClientInterface
{
    /** @var list<array{method: string, path: string, params: array<string, mixed>}> */
    public array $requests = [];

    /**
     * @param  array<string, array<string, mixed>>  $responses  Keyed by "METHOD /v1/path".
     */
    public function __construct(private array $responses) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array{0: string, 1: int, 2: array<string, string>}
     */
    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
    {
        $path = (string) parse_url($absUrl, PHP_URL_PATH);
        $key = strtoupper($method).' '.$path;
        $this->requests[] = ['method' => strtoupper($method), 'path' => $path, 'params' => $params];

        if (! array_key_exists($key, $this->responses)) {
            return [json_encode(['error' => ['message' => 'No fake response for '.$key, 'type' => 'invalid_request_error']]), 404, []];
        }

        return [json_encode($this->responses[$key]), 200, ['request-id' => 'req_fake']];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function paramsFor(string $method, string $path): ?array
    {
        foreach ($this->requests as $request) {
            if ($request['method'] === $method && $request['path'] === $path) {
                return $request['params'];
            }
        }

        return null;
    }
}
