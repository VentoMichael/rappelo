<?php

namespace App\Services\Twilio;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * The numbers already bought in the Twilio account. It never buys nor
 * releases one: that costs money and stays in the Twilio console.
 */
class TwilioNumbers
{
    public function isConfigured(): bool
    {
        return filled(config('services.twilio.account_sid')) && filled(config('services.twilio.auth_token'));
    }

    /**
     * Numbers that can take calls.
     *
     * @return list<array{sid: string, number: string, can_send_sms: bool}>
     *
     * @throws ConnectionException|RequestException
     */
    public function all(): array
    {
        /** @var list<array{sid: string, phone_number: string, capabilities: array<string, bool>}> $numbers */
        $numbers = $this->http()->get('IncomingPhoneNumbers.json', ['PageSize' => 1000])->json('incoming_phone_numbers', []);
        $usable = [];

        foreach ($numbers as $number) {
            if ($number['capabilities']['voice'] ?? false) {
                $usable[] = [
                    'sid' => $number['sid'],
                    'number' => $number['phone_number'],
                    'can_send_sms' => $number['capabilities']['sms'] ?? false,
                ];
            }
        }

        return $usable;
    }

    /**
     * Sends the calls of this number to Rappelo.
     *
     * @throws ConnectionException|RequestException
     */
    public function connect(string $sid): void
    {
        $this->http()->asForm()->post("IncomingPhoneNumbers/{$sid}.json", [
            'VoiceUrl' => route('webhooks.voice.shared'),
            'VoiceMethod' => 'POST',
        ]);
    }

    private function http(): PendingRequest
    {
        $accountSid = (string) config('services.twilio.account_sid');

        return Http::baseUrl("https://api.twilio.com/2010-04-01/Accounts/{$accountSid}")
            ->withBasicAuth($accountSid, (string) config('services.twilio.auth_token'))
            ->timeout(15)
            ->throw();
    }
}
