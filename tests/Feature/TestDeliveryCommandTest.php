<?php

use App\Models\User;
use App\Notifications\TestDeliveryMessage;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

test('a test SMS and a test e-mail are sent to the configured contact', function () {
    Notification::fake();
    config(['rappelo.test.phone' => '0478 11 22 33', 'rappelo.test.email' => 'artisan@example.test']);

    $this->artisan('rappelo:test-delivery')
        ->expectsOutputToContain('SMS écrit dans storage/logs/laravel.log')
        ->assertSuccessful();

    Notification::assertSentOnDemand(TestDeliveryMessage::class, fn (TestDeliveryMessage $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'artisan@example.test');
});

test('the command fails clearly when no test contact is configured', function () {
    Notification::fake();
    config(['rappelo.test.phone' => null, 'rappelo.test.email' => null]);

    $this->artisan('rappelo:test-delivery')
        ->expectsOutputToContain('RAPPELO_TEST_PHONE')
        ->expectsOutputToContain('RAPPELO_TEST_EMAIL')
        ->assertFailed();

    Notification::assertNothingSent();
});

test('a push test says so when the account has no device yet', function () {
    config(['webpush.vapid.public_key' => 'public', 'webpush.vapid.private_key' => 'private']);
    $user = User::factory()->create();

    $this->artisan('rappelo:test-delivery', ['--push' => $user->email])
        ->expectsOutputToContain('aucun appareil')
        ->assertFailed();
});
