<?php

test('in production, Stripe messages are refused until their signature can be checked', function (string $environment, int $status) {
    config(['cashier.webhook.secret' => null]);
    $this->app->detectEnvironment(fn (): string => $environment);

    $this->postJson(route('cashier.webhook'), ['type' => 'invoice.unknown_event'])->assertStatus($status);
})->with([
    'production' => ['production', 403],
    'development' => ['local', 200],
]);
