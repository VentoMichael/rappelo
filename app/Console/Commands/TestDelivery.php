<?php

namespace App\Console\Commands;

use App\Actions\SendTestPush;
use App\Models\User;
use App\Notifications\TestDeliveryMessage;
use App\Services\Sms\SmsFailed;
use App\Services\Sms\SmsManager;
use App\Support\PhoneNumber;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Throwable;

#[Signature('rappelo:test-delivery {--phone= : GSM to text (default RAPPELO_TEST_PHONE)} {--email= : Address to mail (default RAPPELO_TEST_EMAIL)} {--sms-only} {--mail-only} {--push= : Instead, send a push notification to the devices of the account with this e-mail}')]
#[Description('Send one real SMS and one real e-mail, or a push notification, with the configured providers, to check they arrive')]
class TestDelivery extends Command
{
    public function handle(SmsManager $sms): int
    {
        if (filled($this->option('push'))) {
            return $this->sendPush((string) $this->option('push')) ? self::SUCCESS : self::FAILURE;
        }

        $smsSent = $this->option('mail-only') || $this->sendSms($sms);
        $mailSent = $this->option('sms-only') || $this->sendMail();

        return $smsSent && $mailSent ? self::SUCCESS : self::FAILURE;
    }

    private function sendPush(string $email): bool
    {
        if (blank(config('webpush.vapid.public_key')) || blank(config('webpush.vapid.private_key'))) {
            $this->error('Push : clés absentes. Lancez « php artisan webpush:vapid ».');

            return false;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null || $user->pushSubscriptions()->doesntExist()) {
            $this->error("Push : aucun appareil pour {$email}. Connectez-vous, ouvrez « Tester Rappelo » et activez les notifications.");

            return false;
        }

        $result = app(SendTestPush::class)->handle($user);

        foreach ($result['errors'] as $error) {
            $this->warn("Push refusé par un appareil : {$error}");
        }

        $this->info("Push accepté pour {$result['sent']} appareil(s).");

        return $result['sent'] > 0;
    }

    private function sendSms(SmsManager $sms): bool
    {
        $phone = PhoneNumber::normalize($this->option('phone') ?: config('rappelo.test.phone'));

        if ($phone === null) {
            $this->error('SMS : aucun numéro. Mettez RAPPELO_TEST_PHONE dans le .env ou passez --phone.');

            return false;
        }

        $driver = $sms->getDefaultDriver();

        try {
            $id = $sms->driver()->send((string) config('rappelo.sms_from'), $phone, 'Rappelo : SMS de test. Si vous lisez ceci, les SMS arrivent bien.');
        } catch (SmsFailed $exception) {
            $this->error("SMS refusé ({$driver}) : {$exception->getMessage()}");

            return false;
        }

        $this->info($sms->isSimulated()
            ? 'SMS écrit dans storage/logs/laravel.log : choisissez RAPPELO_SMS_DRIVER=android, vonage ou twilio pour un vrai envoi.'
            : "SMS accepté pour {$phone} via « {$driver} » (id {$id}). Il arrive en quelques secondes.");

        return true;
    }

    private function sendMail(): bool
    {
        $email = $this->option('email') ?: config('rappelo.test.email');

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('E-mail : aucune adresse. Mettez RAPPELO_TEST_EMAIL dans le .env ou passez --email.');

            return false;
        }

        $mailer = config('mail.default');

        try {
            Mail::alwaysTo($email);
            Notification::route('mail', $email)->notifyNow(new TestDeliveryMessage);
        } catch (Throwable $exception) {
            $this->error("E-mail refusé ({$mailer}) : {$exception->getMessage()}");

            return false;
        }

        $this->info(in_array($mailer, ['log', 'array'], true)
            ? "E-mail écrit dans storage/logs/laravel.log (MAIL_MAILER={$mailer}) : configurez un vrai serveur SMTP pour un vrai envoi."
            : "E-mail envoyé à {$email} via « {$mailer} ». Pensez à regarder les indésirables.");

        return true;
    }
}
