<?php

use App\Enums\CompanyStatus;
use App\Jobs\SyncCompanyBilling;
use App\Models\BillingEvent;
use App\Models\Company;
use App\Models\Invoice;
use App\Notifications\Billing\PaymentFailed;
use App\Notifications\Billing\SubscriptionEnded;
use App\Services\Billing\BillingProvider;
use App\Services\Billing\SubscriptionState;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Cashier\Events\WebhookHandled;
use Tests\Fakes\FakeBillingProvider;

beforeEach(function () {
    $this->billing = new FakeBillingProvider;
    $this->app->instance(BillingProvider::class, $this->billing);
    Notification::fake();
});

test('a paid subscription ends the trial and activates the artisan', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Trialing]);
    $this->billing->state = SubscriptionState::Active;

    SyncCompanyBilling::dispatchSync($company);

    expect($company->refresh()->status)->toBe(CompanyStatus::Active)
        ->and($company->trial_ends_at)->toBeNull();
});

test('a failed payment opens the grace period once and warns the artisan', function () {
    $this->freezeSecond();
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $this->billing->state = SubscriptionState::PastDue;

    SyncCompanyBilling::dispatchSync($company);
    SyncCompanyBilling::dispatchSync($company->refresh());

    expect($company->refresh()->status)->toBe(CompanyStatus::PastDue)
        ->and($company->grace_ends_at->equalTo(now()->addDays(config('rappelo.grace_days'))))->toBeTrue();
    Notification::assertSentToTimes($company, PaymentFailed::class, 1);
});

test('an ended subscription cancels the artisan', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $this->billing->state = SubscriptionState::Ended;

    SyncCompanyBilling::dispatchSync($company);

    expect($company->refresh()->status)->toBe(CompanyStatus::Cancelled)
        ->and($company->cancelled_at)->not->toBeNull();
    Notification::assertSentTo($company, SubscriptionEnded::class);
});

test('a subscription being cancelled keeps the artisan active', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $this->billing->state = SubscriptionState::Cancelling;

    SyncCompanyBilling::dispatchSync($company);

    expect($company->refresh()->status)->toBe(CompanyStatus::Active);
});

test('invoices are copied once and updated when their status changes', function () {
    $company = Company::factory()->create();
    $this->billing->invoices = [FakeBillingProvider::invoice('in_1', 'open')];

    SyncCompanyBilling::dispatchSync($company);
    $this->billing->invoices = [FakeBillingProvider::invoice('in_1', 'paid')];
    SyncCompanyBilling::dispatchSync($company);

    $invoice = Invoice::query()->sole();
    expect($invoice->company_id)->toBe($company->id)
        ->and($invoice->status)->toBe('paid')
        ->and($invoice->amount_incl_vat)->toBe(3509)
        ->and($invoice->amount_excl_vat + $invoice->vat)->toBe(3509);
});

test('nothing is synced while billing is not configured', function () {
    $this->billing->configured = false;
    $this->billing->state = SubscriptionState::Ended;
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);

    SyncCompanyBilling::dispatchSync($company);

    expect($company->refresh()->status)->toBe(CompanyStatus::Active);
});

test('a webhook event is recorded once and syncs its artisan', function () {
    Queue::fake();
    $company = Company::factory()->create(['stripe_id' => 'cus_123']);
    $payload = ['id' => 'evt_1', 'type' => 'invoice.paid', 'data' => ['object' => ['customer' => 'cus_123']]];

    event(new WebhookHandled($payload));
    event(new WebhookHandled($payload));

    expect(BillingEvent::query()->count())->toBe(1)
        ->and(BillingEvent::query()->sole()->processed_at)->not->toBeNull();
    Queue::assertPushed(SyncCompanyBilling::class, fn (SyncCompanyBilling $job): bool => $job->company->is($company));
    Queue::assertCount(1);
});

test('the nightly sync only covers artisans known to the provider', function () {
    Queue::fake();
    $known = Company::factory()->create(['stripe_id' => 'cus_known']);
    Company::factory()->create(['stripe_id' => null]);

    $this->artisan('billing:sync')->assertSuccessful();

    Queue::assertPushed(SyncCompanyBilling::class, 1);
    Queue::assertPushed(SyncCompanyBilling::class, fn (SyncCompanyBilling $job): bool => $job->company->is($known));
});

test('a payment reactivates an unpaid artisan, but not one suspended by an admin', function (?string $graceEndsAt, CompanyStatus $expected) {
    $company = Company::factory()->suspended()->create(['grace_ends_at' => $graceEndsAt]);
    $this->billing->state = SubscriptionState::Active;

    SyncCompanyBilling::dispatchSync($company);

    expect($company->refresh()->status)->toBe($expected);
})->with([
    'unpaid' => ['2026-01-01 00:00:00', CompanyStatus::Active],
    'suspended by an admin' => [null, CompanyStatus::Suspended],
]);

test('an artisan who comes back and leaves again has their data erased again', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Cancelled, 'cancelled_at' => now()->subYear(), 'data_purged_at' => now()->subYear()]);
    $this->billing->state = SubscriptionState::Active;

    SyncCompanyBilling::dispatchSync($company);

    expect($company->refresh()->data_purged_at)->toBeNull();
});
