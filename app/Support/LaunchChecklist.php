<?php

namespace App\Support;

use App\Console\Commands\BackupDatabase;
use App\Jobs\RecordQueueHeartbeat;
use App\Models\Company;
use App\Models\FailedJob;
use App\Models\RappeloNumber;
use App\Models\User;
use App\Services\Peppol\UblInvoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Everything that must be in place before Rappelo is sold to real artisans.
 * It reads settings and says what is missing; it never shows a secret.
 */
class LaunchChecklist
{
    public const SCHEDULER_HEARTBEAT = 'rappelo-heartbeat:scheduler';

    /**
     * Test keys published by Cloudflare: they let every robot through.
     */
    private const TURNSTILE_TEST_KEY = '/^[123]x0{10}/';

    /**
     * @return list<LaunchCheck>
     */
    public function all(): array
    {
        return [
            ...$this->website(),
            ...$this->company(),
            ...$this->payment(),
            ...$this->telephony(),
            ...$this->messages(),
            ...$this->accounts(),
            ...$this->operations(),
        ];
    }

    /**
     * @return list<LaunchCheck>
     */
    public function missing(): array
    {
        return array_values(array_filter($this->all(), fn (LaunchCheck $check): bool => ! $check->passes && $check->isBlocking));
    }

    /**
     * @return list<LaunchCheck>
     */
    private function website(): array
    {
        $group = __('Site');
        $url = (string) config('app.url');
        $host = (string) parse_url($url, PHP_URL_HOST);
        $isPublicAddress = str_starts_with($url, 'https://') && ! Str::contains($host, ['localhost', '127.0.0.1', 'trycloudflare.com']);

        return [
            new LaunchCheck($group, __('Mode production'), app()->isProduction(), 'APP_ENV=production'),
            new LaunchCheck($group, __('Détails des erreurs cachés aux visiteurs'), ! config('app.debug'), 'APP_DEBUG=false'),
            new LaunchCheck($group, __('Adresse publique en https'), $isPublicAddress, __('APP_URL=https://votre-domaine.be : les liens des SMS partent de cette adresse.')),
            new LaunchCheck($group, __('Formulaire protégé contre les robots'), $this->hasRealTurnstileKeys(), __('Créez un site gratuit sur Cloudflare Turnstile : TURNSTILE_SITE_KEY et TURNSTILE_SECRET.')),
            new LaunchCheck($group, __('Envoi de photos jusqu\'à 12 Mo'), $this->megabytes('upload_max_filesize') >= 12 && $this->megabytes('post_max_size') >= 64, 'php.ini : upload_max_filesize = 12M, post_max_size = 64M', isBlocking: false),
        ];
    }

    /**
     * @return list<LaunchCheck>
     */
    private function company(): array
    {
        $group = __('Votre entreprise');
        $seller = config('rappelo.peppol.seller');
        $hasAddress = filled($seller['address']) && filled($seller['postcode']) && filled($seller['city']);

        return [
            new LaunchCheck($group, __('Nom et adresse'), filled($seller['name']) && $hasAddress, __('Obligatoires dans les mentions légales et sur les factures : RAPPELO_SELLER_NAME, _ADDRESS, _POSTCODE, _CITY.')),
            new LaunchCheck($group, __('Numéro de TVA belge valide'), UblInvoice::enterpriseNumber($seller['vat_number']) !== null, 'RAPPELO_SELLER_VAT=BE…'),
            new LaunchCheck($group, __('E-mail de contact'), filter_var($seller['email'], FILTER_VALIDATE_EMAIL) !== false, 'RAPPELO_SELLER_EMAIL'),
            new LaunchCheck($group, __('Hébergeur et service d\'e-mail nommés'), filled(config('rappelo.legal.host')) && filled(config('rappelo.legal.mail_provider')), __('Affichés dans la politique de confidentialité : RAPPELO_HOST et RAPPELO_MAIL_PROVIDER.')),
            new LaunchCheck($group, __('Textes légaux relus par un juriste'), (bool) config('rappelo.legal.reviewed'), __('Faites relire les conditions et la confidentialité, puis mettez RAPPELO_LEGAL_REVIEWED=true.')),
        ];
    }

    /**
     * @return list<LaunchCheck>
     */
    private function payment(): array
    {
        $group = __('Paiement');
        $isLive = Str::startsWith((string) config('cashier.secret'), ['sk_live_', 'rk_live_']) && str_starts_with((string) config('cashier.key'), 'pk_live_');

        return [
            new LaunchCheck($group, __('Vraies clés Stripe'), $isLive, __('Avec des clés de test, aucun paiement n\'est réel : STRIPE_KEY et STRIPE_SECRET.')),
            new LaunchCheck($group, __('Formule choisie dans Stripe'), filled(config('rappelo.billing.product')) || filled(config('rappelo.billing.price')), 'STRIPE_PRODUCT'),
            new LaunchCheck($group, __('Messages de Stripe vérifiés'), filled(config('cashier.webhook.secret')), __('Dans Stripe, ajoutez le webhook :url, puis STRIPE_WEBHOOK_SECRET.', ['url' => route('cashier.webhook')])),
            new LaunchCheck($group, __('TVA de 21 % sur les factures'), filled(config('rappelo.billing.tax_rate')), 'STRIPE_TAX_RATE=txr_…'),
            new LaunchCheck($group, __('Factures envoyées par Peppol'), $this->sendsPeppolInvoices(), __('Obligatoire entre entreprises belges : RAPPELO_PEPPOL_DRIVER=billit, BILLIT_API_KEY, BILLIT_PARTY_ID et l\'adresse de production dans BILLIT_URL.')),
        ];
    }

    /**
     * @return list<LaunchCheck>
     */
    private function telephony(): array
    {
        $group = __('Appels et SMS');
        $usesTwilio = config('rappelo.sms_driver') === 'twilio';
        $freeNumbers = RappeloNumber::query()->available()->count();
        $waiting = Company::query()->waitingForNumber()->count();

        return [
            new LaunchCheck($group, __('Vrais SMS par Twilio'), $usesTwilio, 'RAPPELO_SMS_DRIVER=twilio'),
            new LaunchCheck($group, __('Compte Twilio relié'), filled(config('services.twilio.account_sid')) && filled(config('services.twilio.auth_token')), 'TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN'),
            new LaunchCheck($group, __('Numéro commun pour les SMS'), PhoneNumber::isBelgianMobile(config('rappelo.sms_from')), __('Twilio refuse un nom comme expéditeur en Belgique. Mettez un GSM belge acheté chez Twilio : RAPPELO_SMS_FROM=+32…')),
            new LaunchCheck($group, __('Numéros libres pour les nouveaux artisans'), $freeNumbers > 0 && $waiting === 0, __(':free libre(s), :waiting artisan(s) en attente. Ajoutez-en dans « Numéros Rappelo ».', ['free' => $freeNumbers, 'waiting' => $waiting])),
            // No Belgian number starts with 0 after the area code: these come from the demo.
            new LaunchCheck($group, __('Aucun numéro de démo'), RappeloNumber::query()->whereLike('number', '+3240%')->doesntExist(), __('Les numéros 04 000 … sont fictifs : retirez-les.')),
        ];
    }

    /**
     * @return list<LaunchCheck>
     */
    private function messages(): array
    {
        $group = __('E-mails et notifications');
        $from = (string) config('mail.from.address');
        $hasSmtpServer = filled(config('mail.mailers.smtp.host')) && ! in_array(config('mail.mailers.smtp.host'), ['mailpit', 'localhost', '127.0.0.1'], true);
        $isRealMailer = match (config('mail.default')) {
            'log', 'array' => false,
            'smtp' => $hasSmtpServer,
            default => true,
        };

        return [
            new LaunchCheck($group, __('Vrai service d\'e-mail'), $isRealMailer, 'MAIL_MAILER, MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD'),
            new LaunchCheck($group, __('Expéditeur à votre nom de domaine'), $from !== '' && ! Str::endsWith($from, ['@example.com', '@gmail.com', '@hotmail.com', '@outlook.com']), __('Une adresse Gmail ou Hotmail finit souvent en indésirable : MAIL_FROM_ADDRESS.')),
            new LaunchCheck($group, __('Notifications sur téléphone'), filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key')) && filled(config('webpush.vapid.subject')), 'php artisan webpush:vapid, VAPID_SUBJECT'),
        ];
    }

    /**
     * @return list<LaunchCheck>
     */
    private function accounts(): array
    {
        $group = __('Comptes');
        $admins = User::query()->where('is_admin', true)->get();

        return [
            new LaunchCheck($group, __('Un administrateur au moins'), $admins->isNotEmpty(), 'php artisan rappelo:admin vous@votre-domaine.be'),
            new LaunchCheck($group, __('Double authentification des administrateurs'), $admins->isNotEmpty() && $admins->every(fn (User $admin): bool => $admin->two_factor_confirmed_at !== null), __('À activer par chacun dans Mon compte → Sécurité.')),
            new LaunchCheck($group, __('Aucun compte de démo'), User::query()->whereLike('email', '%@example.com')->doesntExist(), __('Les comptes @example.com ont un mot de passe connu de tous : partez d\'une base vide.')),
        ];
    }

    /**
     * @return list<LaunchCheck>
     */
    private function operations(): array
    {
        $group = __('Fonctionnement');
        $failedJobs = FailedJob::query()->count();

        return [
            new LaunchCheck($group, __('Tâches planifiées actives'), $this->isRecent(Cache::get(self::SCHEDULER_HEARTBEAT), minutes: 5), __('Elles envoient les rappels de rendez-vous : lancez schedule:work ou le cron.')),
            new LaunchCheck($group, __('File d\'attente active'), $this->isRecent(Cache::get(RecordQueueHeartbeat::CACHE_KEY), minutes: 15), __('Elle envoie les SMS et les e-mails : lancez queue:work.')),
            new LaunchCheck($group, __('Sauvegarde de moins de 2 jours'), $this->isRecent(Cache::get(BackupDatabase::CACHE_KEY), minutes: 2 * 24 * 60), 'php artisan rappelo:backup'),
            new LaunchCheck($group, __('Aucune tâche en échec'), $failedJobs === 0, __(':count en échec, à voir dans « Tâches en échec ».', ['count' => $failedJobs]), isBlocking: false),
        ];
    }

    private function hasRealTurnstileKeys(): bool
    {
        $siteKey = (string) config('rappelo.turnstile.site_key');

        return $siteKey !== '' && filled(config('rappelo.turnstile.secret')) && preg_match(self::TURNSTILE_TEST_KEY, $siteKey) !== 1;
    }

    private function sendsPeppolInvoices(): bool
    {
        $billit = config('rappelo.peppol.billit');

        return config('rappelo.peppol.driver') === 'billit'
            && filled($billit['api_key'])
            && filled($billit['party_id'])
            && filled($billit['url'])
            && ! str_contains((string) $billit['url'], 'sandbox');
    }

    private function isRecent(mixed $timestamp, int $minutes): bool
    {
        return is_int($timestamp) && Carbon::createFromTimestamp($timestamp)->gte(now()->subMinutes($minutes));
    }

    private function megabytes(string $setting): float
    {
        return ini_parse_quantity((string) ini_get($setting)) / 1024 / 1024;
    }
}
