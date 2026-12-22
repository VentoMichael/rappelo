<?php

namespace App\Services\Sms;

use Illuminate\Support\Manager;

/**
 * Picks the SMS provider named by RAPPELO_SMS_DRIVER. An unknown name is an
 * error: falling back to the log would silently lose every SMS.
 */
class SmsManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return (string) $this->config->get('rappelo.sms_driver');
    }

    /**
     * Whether SMS are only written down, without reaching any phone.
     */
    public function isSimulated(): bool
    {
        return $this->getDefaultDriver() === 'log';
    }

    protected function createLogDriver(): SmsGateway
    {
        return new LogSmsGateway;
    }

    protected function createTwilioDriver(): SmsGateway
    {
        return new TwilioSmsGateway(
            (string) $this->config->get('services.twilio.account_sid'),
            (string) $this->config->get('services.twilio.auth_token'),
        );
    }

    protected function createAndroidDriver(): SmsGateway
    {
        return new AndroidSmsGateway(
            (string) $this->config->get('services.sms_gate.url'),
            (string) $this->config->get('services.sms_gate.username'),
            (string) $this->config->get('services.sms_gate.password'),
        );
    }

    protected function createVonageDriver(): SmsGateway
    {
        return new VonageSmsGateway(
            (string) $this->config->get('services.vonage.key'),
            (string) $this->config->get('services.vonage.secret'),
        );
    }
}
