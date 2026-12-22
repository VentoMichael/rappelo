<?php

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Services\Billing\BillingFailed;
use App\Services\Billing\Plan;
use App\Services\Billing\StripeBillingProvider;
use App\Services\Billing\SubscriptionState;
use Illuminate\Support\Facades\Cache;
use Stripe\ApiRequestor;
use Tests\Fakes\FakeStripeClient;

function stripePrice(string $id, int $amount, string $interval): array
{
    return [
        'id' => $id,
        'object' => 'price',
        'active' => true,
        'currency' => 'eur',
        'unit_amount' => $amount,
        'type' => 'recurring',
        'recurring' => ['interval' => $interval, 'interval_count' => 1],
        'product' => ['id' => 'prod_standard', 'object' => 'product', 'default_price' => 'price_monthly'],
    ];
}

function stripeSubscription(): array
{
    return [
        'id' => 'sub_dupont',
        'object' => 'subscription',
        'customer' => 'cus_dupont',
        'status' => 'trialing',
        'trial_end' => now()->addDays(20)->getTimestamp(),
        'cancel_at_period_end' => false,
        'items' => ['object' => 'list', 'data' => [[
            'id' => 'si_dupont',
            'object' => 'subscription_item',
            'quantity' => 1,
            'price' => ['id' => 'price_yearly', 'object' => 'price', 'product' => 'prod_standard'],
        ]]],
    ];
}

beforeEach(function () {
    config(['cashier.secret' => 'sk_test_fake', 'rappelo.billing.product' => 'prod_standard', 'rappelo.billing.price' => null]);

    $this->stripe = new FakeStripeClient([
        'GET /v1/prices' => ['object' => 'list', 'has_more' => false, 'url' => '/v1/prices', 'data' => [
            stripePrice('price_free', 0, 'month'),
            stripePrice('price_yearly', 29900, 'year'),
            stripePrice('price_old_monthly', 2500, 'month'),
            stripePrice('price_monthly', 2990, 'month'),
        ]],
        'GET /v1/customers/cus_dupont' => ['id' => 'cus_dupont', 'object' => 'customer'],
        'POST /v1/checkout/sessions' => ['id' => 'cs_test', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/cs_test'],
        'GET /v1/subscriptions' => ['object' => 'list', 'has_more' => false, 'url' => '/v1/subscriptions', 'data' => [stripeSubscription()]],
        'GET /v1/subscriptions/sub_dupont' => stripeSubscription(),
        'DELETE /v1/subscriptions/sub_dupont' => [...stripeSubscription(), 'status' => 'canceled'],
    ]);
    ApiRequestor::setHttpClient($this->stripe);
});

afterEach(function () {
    ApiRequestor::setHttpClient(null);
});

test('the product offers its default monthly price and its yearly price, never the free one', function () {
    $plans = app(StripeBillingProvider::class)->plans();

    expect($plans)->toHaveCount(2)
        ->and($plans[0])->id->toBe('price_monthly')->amount->toBe(2990)->interval->toBe(Plan::MONTH)
        ->and($plans[1])->id->toBe('price_yearly')->amount->toBe(29900)->interval->toBe(Plan::YEAR)
        ->and($plans[1]->savingsComparedTo($plans[0]))->toBe(17);

    expect($this->stripe->paramsFor('GET', '/v1/prices'))->toMatchArray(['product' => 'prod_standard', 'active' => true]);
});

test('plans are cached so pages do not call Stripe on every visit', function () {
    app(StripeBillingProvider::class)->plans();
    app(StripeBillingProvider::class)->plans();

    expect($this->stripe->requests)->toHaveCount(1);
});

test('no plans are offered when Stripe fails, and the failure is not cached', function () {
    ApiRequestor::setHttpClient(new FakeStripeClient([]));

    expect(app(StripeBillingProvider::class)->plans())->toBe([])
        ->and(Cache::has('billing.stripe.plans.prod_standard'))->toBeFalse();
});

test('an artisan subscribing during the free month is only charged when it ends', function () {
    $company = Company::factory()->create(['stripe_id' => 'cus_dupont', 'status' => CompanyStatus::Trialing, 'trial_ends_at' => now()->addDays(20)]);

    $url = app(StripeBillingProvider::class)->checkoutUrl($company, new Plan('price_yearly', Plan::YEAR, 29900), 'https://app.test/ok', 'https://app.test/back');

    $session = $this->stripe->paramsFor('POST', '/v1/checkout/sessions');

    expect($url)->toBe('https://checkout.stripe.test/cs_test')
        ->and($session['line_items'][0]['price'])->toBe('price_yearly')
        ->and($session['subscription_data']['trial_end'])->toBe($company->trial_ends_at->getTimestamp())
        ->and($session['locale'])->toBe('fr');
});

test('an artisan whose trial is over pays from the first day', function () {
    $company = Company::factory()->create(['stripe_id' => 'cus_dupont', 'status' => CompanyStatus::Suspended, 'trial_ends_at' => now()->subDay()]);

    app(StripeBillingProvider::class)->checkoutUrl($company, new Plan('price_monthly', Plan::MONTH, 2990), 'https://app.test/ok', 'https://app.test/back');

    expect($this->stripe->paramsFor('POST', '/v1/checkout/sessions')['subscription_data']['trial_end'] ?? null)->toBeNull();
});

test('a subscription paid at checkout is picked up even before Stripe\'s webhook arrives', function () {
    $company = Company::factory()->create(['stripe_id' => 'cus_dupont', 'status' => CompanyStatus::Trialing]);

    $status = app(StripeBillingProvider::class)->subscriptionStatus($company);

    expect($status->state)->toBe(SubscriptionState::Active)
        ->and($status->planId)->toBe('price_yearly')
        ->and($status->onTrial())->toBeTrue()
        ->and($company->subscriptions()->sole())->stripe_id->toBe('sub_dupont')->stripe_status->toBe('trialing');
});

test('stopping at once ends the subscription at Stripe, even one we have not recorded yet', function () {
    $company = Company::factory()->create(['stripe_id' => 'cus_dupont']);

    app(StripeBillingProvider::class)->cancelNow($company);

    expect($this->stripe->paramsFor('GET', '/v1/subscriptions')['customer'])->toBe('cus_dupont')
        ->and($this->stripe->paramsFor('DELETE', '/v1/subscriptions/sub_dupont'))->not->toBeNull();
});

test('a subscription Stripe refuses to stop is reported as a failure', function () {
    ApiRequestor::setHttpClient(new FakeStripeClient([]));
    $company = Company::factory()->create(['stripe_id' => 'cus_dupont']);

    app(StripeBillingProvider::class)->cancelNow($company);
})->throws(BillingFailed::class);

test('cancelling an unpaid subscription does not make it paid', function () {
    $company = Company::factory()->create(['stripe_id' => 'cus_dupont']);
    $company->subscriptions()->create([
        'type' => StripeBillingProvider::SUBSCRIPTION,
        'stripe_id' => 'sub_dupont',
        'stripe_status' => 'past_due',
        'stripe_price' => 'price_monthly',
        'ends_at' => now()->addDays(10),
    ]);

    expect(app(StripeBillingProvider::class)->storedStatus($company)->state)->toBe(SubscriptionState::PastDue);
});
