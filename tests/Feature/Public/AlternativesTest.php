<?php

use App\Enums\CompanyStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\LeadDeclined;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create(['trade' => 'plombier']);
    $this->lead = Lead::factory()
        ->for($this->company)
        ->for(Customer::factory()->for($this->company)->state(['name' => 'Lucie Martin', 'phone' => '+32470112233', 'postcode' => '4000']))
        ->create(['status' => LeadStatus::Declined, 'decline_message' => 'Complet ce mois-ci.', 'description' => 'Robinet cassé']);
});

test('a declined client sees artisans of the same trade in their area, the nearest first', function () {
    $everywhere = Company::factory()->create(['trade' => 'plombier', 'name' => 'Partout SRL']);
    $local = Company::factory()->create(['trade' => 'plombier', 'name' => 'Sanitaire Lemaire', 'postcodes' => ['4000']]);
    Company::factory()->create(['trade' => 'electricien', 'name' => 'Autre Métier']);
    Company::factory()->create(['trade' => 'plombier', 'name' => 'Trop Loin', 'postcodes' => ['1000']]);
    Company::factory()->suspended()->create(['trade' => 'plombier', 'name' => 'Service Suspendu']);

    expect($this->company->alternativesFor($this->lead)->modelKeys())->toBe([$local->id, $everywhere->id]);

    $this->get($this->lead->trackingUrl())
        ->assertOk()
        ->assertSeeInOrder(['Sanitaire Lemaire', 'Partout SRL'])
        ->assertDontSee(['Autre Métier', 'Trop Loin', 'Service Suspendu']);
});

test('an urgent request is only sent on to artisans who take urgent work', function () {
    Company::factory()->create(['trade' => 'plombier', 'accepts_urgent' => false]);
    $this->lead->update(['is_urgent' => true]);

    expect($this->company->alternativesFor($this->lead))->toBeEmpty();
});

test('nobody is suggested without a shared trade, or before the refusal', function (?string $trade, LeadStatus $status) {
    Company::factory()->create(['trade' => $trade, 'name' => 'Sanitaire Lemaire']);
    $this->company->update(['trade' => $trade]);
    $this->lead->update(['status' => $status]);

    $this->get($this->lead->trackingUrl())->assertOk()->assertDontSee('Sanitaire Lemaire');
})->with([
    'trade unknown' => [null, LeadStatus::Declined],
    'trade not in the list' => ['autre', LeadStatus::Declined],
    'request still open' => ['plombier', LeadStatus::New],
]);

test('an artisan\'s practice request never reaches real colleagues', function () {
    Company::factory()->create(['trade' => 'plombier']);
    $this->lead->update(['source' => LeadSource::Test]);
    $this->app['env'] = 'production';

    expect($this->company->alternativesFor($this->lead))->toBeEmpty();
});

test('the refusal tells the client where to find the others, and stays short when there are none', function () {
    $sms = fn (): string => (new LeadDeclined($this->lead->fresh()))->toSms($this->lead->customer)->body;

    expect($sms())->not->toContain($this->lead->trackingUrl());

    Company::factory()->create(['trade' => 'plombier', 'name' => 'Sanitaire Lemaire']);

    expect($sms())->toContain($this->lead->trackingUrl())
        ->and((string) (new LeadDeclined($this->lead->fresh()))->toMail($this->lead->customer)->render())->toContain('Sanitaire Lemaire');
});

test('the client finds their request already filled in, and nothing is sent before they agree', function () {
    $other = Company::factory()->create(['trade' => 'plombier']);

    // Signed in as the other artisan: their own data scope must not hide the client's request.
    $this->actingAs(User::factory()->forCompany($other)->create())
        ->get($other->publicUrl(LeadSource::Referral, ['demande' => $this->lead->public_token]))
        ->assertOk()
        ->assertSee(['Lucie Martin', '0470 11 22 33', 'Robinet cassé', 'Nous avons repris votre demande']);

    expect(Lead::query()->withoutGlobalScopes()->where('company_id', $other->id)->exists())->toBeFalse();
});

test('a request that was not declined cannot be read through another artisan\'s form', function () {
    $this->lead->update(['status' => LeadStatus::New]);

    $this->get(Company::factory()->create()->publicUrl(LeadSource::Referral, ['demande' => $this->lead->public_token]))
        ->assertOk()
        ->assertDontSee('Lucie Martin');
});

test('the artisan knows before refusing that colleagues will be shown', function () {
    Company::factory()->create(['trade' => 'plombier', 'status' => CompanyStatus::Active]);
    $this->lead->update(['status' => LeadStatus::New]);

    Livewire::actingAs(User::factory()->forCompany($this->company)->create())
        ->test('pages::app.lead', ['lead' => $this->lead])
        ->assertSee('Le client verra aussi 1 autre artisan');
});
