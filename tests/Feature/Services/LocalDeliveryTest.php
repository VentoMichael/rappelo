<?php

use App\Providers\AppServiceProvider;
use App\Services\Sms\SmsFailed;
use App\Services\Sms\SmsGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config([
        'rappelo.sms_driver' => 'android',
        'services.sms_gate' => ['url' => 'https://sms.example.test', 'username' => 'user', 'password' => 'secret'],
        'rappelo.test' => ['phone' => '0478 11 22 33', 'email' => 'dev@example.test'],
    ]);
    Http::fake(['*' => Http::response(['id' => 'abc'], 202)]);
});

test('on a development machine, real SMS only reach the developer', function () {
    $this->app['env'] = 'local';

    app(SmsGateway::class)->send('Rappelo', '+32470123456', 'Bonjour');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => str_contains($request->body(), '+32478112233') && ! str_contains($request->body(), '+32470123456'));
});

test('without a test number, no real SMS leaves a development machine', function () {
    $this->app['env'] = 'local';
    config(['rappelo.test.phone' => null]);

    expect(fn () => app(SmsGateway::class)->send('Rappelo', '+32470123456', 'Bonjour'))->toThrow(SmsFailed::class);

    Http::assertNothingSent();
});

test('in production, SMS reach the client', function () {
    $this->app['env'] = 'production';

    app(SmsGateway::class)->send('Rappelo', '+32470123456', 'Bonjour');

    Http::assertSent(fn (Request $request): bool => str_contains($request->body(), '+32470123456'));
});

test('real e-mails go to the developer only on a development machine', function (string $environment, string $recipient) {
    $this->app['env'] = $environment;
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'array']);
    (new AppServiceProvider($this->app))->boot();

    Mail::raw('Bonjour', fn ($message) => $message->to('client@example.test'));

    $sent = Mail::mailer()->getSymfonyTransport()->messages()->sole();
    expect($sent->getEnvelope()->getRecipients()[0]->getAddress())->toBe($recipient);
})->with([
    'local' => ['local', 'dev@example.test'],
    'production' => ['production', 'client@example.test'],
]);
