<?php

use App\Console\Commands\BackupDatabase;
use App\Jobs\RecordQueueHeartbeat;
use App\Models\RappeloNumber;
use App\Models\User;
use App\Support\LaunchCheck;
use App\Support\LaunchChecklist;
use Illuminate\Support\Facades\Cache;

/**
 * Everything a real server needs, with invented values.
 */
function readyToSell(): void
{
    app()->detectEnvironment(fn (): string => 'production');
    config([
        'app.debug' => false,
        'app.url' => 'https://rappelo.test',
        'rappelo.turnstile' => ['site_key' => '0x4AAAA', 'secret' => 'secret'],
        'rappelo.peppol.seller' => ['name' => 'Rappelo SRL', 'vat_number' => 'BE0123456749', 'address' => 'Rue Neuve 1', 'postcode' => '4000', 'city' => 'Liège', 'email' => 'info@rappelo.test', 'iban' => null],
        'rappelo.legal.host' => 'Hébergeur', 'rappelo.legal.mail_provider' => 'Service mail', 'rappelo.legal.reviewed' => true,
        'cashier.key' => 'pk_live_1', 'cashier.secret' => 'sk_live_1', 'cashier.webhook.secret' => 'whsec_1',
        'rappelo.billing.product' => 'prod_1', 'rappelo.billing.tax_rate' => 'txr_1',
        'rappelo.peppol.driver' => 'billit', 'rappelo.peppol.billit' => ['url' => 'https://api.billit.test', 'api_key' => 'key', 'party_id' => '1'],
        'rappelo.sms_driver' => 'twilio', 'rappelo.sms_from' => '+32460000000',
        'services.twilio.account_sid' => 'AC1', 'services.twilio.auth_token' => 'token',
        'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.rappelo.test', 'mail.from.address' => 'bonjour@rappelo.test',
        'webpush.vapid' => ['public_key' => 'a', 'private_key' => 'b', 'subject' => 'https://rappelo.test'],
    ]);
    RappeloNumber::factory()->create();
    User::factory()->create(['email' => 'admin@rappelo.test', 'is_admin' => true, 'two_factor_confirmed_at' => now()]);

    foreach ([LaunchChecklist::SCHEDULER_HEARTBEAT, RecordQueueHeartbeat::CACHE_KEY, BackupDatabase::CACHE_KEY] as $key) {
        Cache::forever($key, now()->getTimestamp());
    }
}

/**
 * @return list<string>
 */
function missingLabels(): array
{
    return array_map(fn (LaunchCheck $check): string => $check->label, app(LaunchChecklist::class)->missing());
}

test('a complete server is ready to sell', function () {
    readyToSell();

    expect(missingLabels())->toBe([]);
    $this->artisan('rappelo:check')->assertSuccessful();
});

test('each gap is reported', function (Closure $break, string $label) {
    readyToSell();
    $break();

    expect(missingLabels())->toBe([$label]);
    $this->artisan('rappelo:check')->assertFailed();
})->with([
    'test payment keys' => [fn () => config(['cashier.secret' => 'sk_test_1']), 'Vraies clés Stripe'],
    'robot test keys' => [fn () => config(['rappelo.turnstile.site_key' => '1x00000000000000000000AA']), 'Formulaire protégé contre les robots'],
    'temporary address' => [fn () => config(['app.url' => 'https://abc.trycloudflare.com']), 'Adresse publique en https'],
    'a name as SMS sender' => [fn () => config(['rappelo.sms_from' => 'Rappelo']), 'Numéro commun pour les SMS'],
    'no company address' => [fn () => config(['rappelo.peppol.seller.address' => null]), 'Nom et adresse'],
    'invoices to the sandbox' => [fn () => config(['rappelo.peppol.billit.url' => 'https://api.sandbox.billit.be']), 'Factures envoyées par Peppol'],
    'no invoicing address' => [fn () => config(['rappelo.peppol.billit.url' => '']), 'Factures envoyées par Peppol'],
    'no mail server' => [fn () => config(['mail.mailers.smtp.host' => '']), 'Vrai service d\'e-mail'],
    'no number left' => [fn () => RappeloNumber::query()->delete(), 'Numéros libres pour les nouveaux artisans'],
    'demo number' => [fn () => RappeloNumber::factory()->create(['number' => '+3240000001']), 'Aucun numéro de démo'],
    'demo account' => [fn () => User::factory()->create(['email' => 'dupont@example.com']), 'Aucun compte de démo'],
    'admin without second factor' => [fn () => User::query()->update(['two_factor_confirmed_at' => null]), 'Double authentification des administrateurs'],
    'worker stopped' => [fn () => Cache::forever(RecordQueueHeartbeat::CACHE_KEY, now()->subHour()->getTimestamp()), 'File d\'attente active'],
]);
