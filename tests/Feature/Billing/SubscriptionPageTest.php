<?php

use App\Enums\CompanyStatus;
use App\Jobs\SyncCompanyBilling;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\Billing\SubscriptionCancelled;
use App\Notifications\Billing\SubscriptionEnded;
use App\Services\Billing\BillingProvider;
use App\Services\Billing\SubscriptionState;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\Fakes\FakeBillingProvider;

beforeEach(function () {
    $this->billing = new FakeBillingProvider;
    $this->app->instance(BillingProvider::class, $this->billing);
    $this->user = User::factory()->forCompany()->create();
    $this->actingAs($this->user);
});

test('an artisan without subscription chooses between the monthly and yearly plans', function () {
    Livewire::test('pages::app.subscription')
        ->assertSeeInOrder(['Mensuel', '29,90', 'Annuel', '17 % d\'économie', '299,00'])
        ->assertSee('En choisissant une formule, vous acceptez les')
        ->call('subscribe', 'price_yearly')
        ->assertRedirectContains('https://pay.example.test/checkout');

    expect($this->billing->checkoutPlanId)->toBe('price_yearly')
        ->and($this->user->company->fresh()->terms_accepted_at)->not->toBeNull();
});

test('an unknown plan cannot be sent to the checkout', function () {
    Livewire::test('pages::app.subscription')
        ->call('subscribe', 'price_free')
        ->assertStatus(404);

    expect($this->billing->calls)->not->toContain('checkout');
});

test('a subscriber still on the free month sees when the first payment is taken', function () {
    $this->billing->state = SubscriptionState::Active;
    $this->billing->planId = 'price_monthly';
    $this->billing->trialEndsAt = now()->addDays(20)->toImmutable();

    Livewire::test('pages::app.subscription')
        ->assertSee('Formule mensuel')
        ->assertSee('Premier prélèvement à cette date');
});

test('online payment is hidden until billing is configured', function () {
    $this->billing->configured = false;

    Livewire::test('pages::app.subscription')
        ->assertDontSee('Choisir le mensuel')
        ->assertSee('contactez-nous')
        ->call('subscribe', 'price_monthly')
        ->assertStatus(404);
});

test('coming back from the checkout syncs the artisan', function () {
    Queue::fake();

    $this->get(route('app.subscription', ['paiement' => 'ok']))
        ->assertOk()
        ->assertSee('Merci, votre paiement est enregistré !');

    Queue::assertPushed(SyncCompanyBilling::class);
});

test('an artisan cancels and then resumes their subscription', function () {
    Notification::fake();
    $this->billing->state = SubscriptionState::Active;
    $company = $this->user->company;

    Livewire::test('pages::app.subscription')
        ->call('cancel')
        ->assertSee('Résiliation enregistrée')
        ->call('resume');

    expect($this->billing->calls)->toBe(['cancel', 'resume']);
    Notification::assertSentTo($company, SubscriptionCancelled::class);
});

test('an artisan whose payment failed can still cancel, and it stops at once', function () {
    Notification::fake();
    $this->billing->state = SubscriptionState::PastDue;

    Livewire::test('pages::app.subscription')
        ->assertSee('Résilier')
        ->call('cancel')
        ->assertHasNoErrors();

    expect($this->billing->calls)->toBe(['cancelNow'])
        ->and($this->user->company->refresh()->status)->toBe(CompanyStatus::Cancelled);
    Notification::assertSentTo($this->user->company, SubscriptionEnded::class);
});

test('an artisan is told when the cancellation did not go through', function () {
    Notification::fake();
    $this->billing->state = SubscriptionState::PastDue;
    $this->billing->fails = true;
    $status = $this->user->company->status;

    Livewire::test('pages::app.subscription')
        ->call('cancel')
        ->assertDispatched('toast-show', fn (string $event, array $params): bool => $params['dataset']['variant'] === 'danger');

    expect($this->user->company->refresh()->status)->toBe($status);
    Notification::assertNothingSent();
});

test('an artisan who already has a subscription cannot take a second one', function (SubscriptionState $state) {
    $this->billing->state = $state;

    Livewire::test('pages::app.subscription')
        ->call('subscribe', 'price_monthly')
        ->assertForbidden();

    expect($this->billing->calls)->toBe([]);
})->with([SubscriptionState::Active, SubscriptionState::PastDue, SubscriptionState::Cancelling]);

test('a subscription that is not active cannot be cancelled', function () {
    Livewire::test('pages::app.subscription')
        ->call('cancel')
        ->assertForbidden();

    expect($this->billing->calls)->toBe([]);
});

test('the artisan only sees their own invoices', function () {
    Invoice::factory()->for($this->user->company)->create(['number' => 'RAP-MINE']);
    Invoice::factory()->for(Company::factory())->create(['number' => 'RAP-OTHER']);

    $this->get(route('app.subscription'))
        ->assertSee('RAP-MINE')
        ->assertDontSee('RAP-OTHER');
});

test('a cancelled artisan can still export their data', function () {
    $user = User::factory()->forCompany(Company::factory()->suspended()->create())->create();

    $this->actingAs($user)->get(route('app.export.customers'))->assertOk();
});
