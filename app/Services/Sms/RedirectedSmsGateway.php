<?php

namespace App\Services\Sms;

/**
 * On a development machine, demo clients have made-up numbers that may belong
 * to someone: every real SMS goes to the developer's own phone instead.
 */
class RedirectedSmsGateway implements SmsGateway
{
    public function __construct(private readonly SmsGateway $gateway, private readonly ?string $testPhone) {}

    public function send(string $from, string $to, string $body): string
    {
        if ($this->testPhone === null) {
            throw new SmsFailed('SMS bloqué : en local, indiquez votre numéro dans RAPPELO_TEST_PHONE pour recevoir les vrais SMS.');
        }

        return $this->gateway->send($from, $this->testPhone, $body);
    }
}
