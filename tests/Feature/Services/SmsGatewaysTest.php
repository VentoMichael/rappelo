<?php

use App\Services\Sms\SmsFailed;
use App\Services\Sms\SmsManager;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const TWILIO_URL = 'https://api.twilio.com/2010-04-01/Accounts/AC1/Messages.json';
const ANDROID_URL = 'https://api.sms-gate.app/3rdparty/v1/messages';
const VONAGE_URL = 'https://rest.nexmo.com/sms/json';

beforeEach(function () {
    config([
        'services.twilio.account_sid' => 'AC1',
        'services.twilio.auth_token' => 'secret',
        'services.sms_gate.url' => ANDROID_URL,
        'services.sms_gate.username' => 'phone',
        'services.sms_gate.password' => 'secret',
        'services.vonage.key' => 'key',
        'services.vonage.secret' => 'secret',
    ]);
});

test('each provider receives the SMS in its own format and gives back its reference', function (string $driver, string $url, string $user, array $response, int $status, array $sent, string $id) {
    Http::fake([$url => Http::response($response, $status)]);

    $providerId = app(SmsManager::class)->driver($driver)->send('+3242000000', '+32470123456', 'Bonjour é');

    expect($providerId)->toBe($id);
    Http::assertSent(fn (Request $request): bool => $request->url() === $url
        && $request->hasHeader('Authorization', 'Basic '.base64_encode("{$user}:secret"))
        && array_intersect_key($request->data(), $sent) === $sent);
})->with([
    'twilio' => ['twilio', TWILIO_URL, 'AC1', ['sid' => 'SM1'], 201, ['From' => '+3242000000', 'To' => '+32470123456', 'Body' => 'Bonjour é'], 'SM1'],
    'android phone' => ['android', ANDROID_URL, 'phone', ['id' => 'abc', 'status' => 'queued'], 202, ['textMessage' => ['text' => 'Bonjour é'], 'phoneNumbers' => ['+32470123456']], 'abc'],
    'vonage' => ['vonage', VONAGE_URL, 'key', ['messages' => [['status' => '0', 'message-id' => 'V1']]], 200, ['from' => '3242000000', 'to' => '32470123456', 'text' => 'Bonjour é'], 'V1'],
]);

test('a refusal is reported with the provider\'s reason', function (string $driver, string $url, array $response, int $status, string $reason) {
    Http::fake([$url => Http::response($response, $status)]);

    expect(fn () => app(SmsManager::class)->driver($driver)->send('+3242000000', '+32470123456', 'Bonjour'))
        ->toThrow(SmsFailed::class, $reason);
})->with([
    'twilio' => ['twilio', TWILIO_URL, ['message' => 'Unverified number'], 400, 'Unverified number'],
    'android phone switched off' => ['android', ANDROID_URL, ['error' => 'NoActiveDevice', 'message' => 'no active device'], 400, 'no active device'],
    'wrong credentials without any explanation' => ['android', ANDROID_URL, [], 401, 'HTTP 401'],
    'vonage, which answers 200 even when it refuses' => ['vonage', VONAGE_URL, ['messages' => [['status' => '29', 'error-text' => 'Non-Whitelisted Destination']]], 200, 'Non-Whitelisted Destination'],
    'vonage with an answer we do not understand' => ['vonage', VONAGE_URL, [], 200, 'Vonage refused'],
]);

test('a provider that cannot be reached is a failure like any other', function (string $driver, string $url) {
    Http::fake([$url => Http::failedConnection()]);

    expect(fn () => app(SmsManager::class)->driver($driver)->send('+3242000000', '+32470123456', 'Bonjour'))
        ->toThrow(SmsFailed::class, 'unreachable');
})->with([
    'twilio' => ['twilio', TWILIO_URL],
    'android phone' => ['android', ANDROID_URL],
    'vonage' => ['vonage', VONAGE_URL],
]);

test('a misspelled provider is an error, not a silent simulation', function () {
    config(['rappelo.sms_driver' => 'twillio']);

    expect(fn () => app(SmsManager::class)->driver())->toThrow(InvalidArgumentException::class);
});
