<?php

namespace App\Services\Sms;

interface SmsGateway
{
    /**
     * Send one SMS and return the provider's message id.
     *
     * @throws SmsFailed
     */
    public function send(string $from, string $to, string $body): string;
}
