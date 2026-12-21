<?php

use App\Jobs\SyncCompanyBilling;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\Billing\SubscriptionCancelled;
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

test('an artisan without subscription is sent to the checkout', function () {
    Livewire::test('pages::app.subscription')
        ->call('subscribe')
        ->assertRedirectContains('https://pay.example.test/checkout');
});

test('online payment is hidden until billing is configured', function () {
    $this->billing->configured = false;

    Livewire::test('pages::app.subscription')
        ->assertDontSee('S\'abonner')
        ->assertSee('contactez-nous')
        ->call('subscribe')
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
