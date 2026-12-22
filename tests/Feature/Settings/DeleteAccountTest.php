<?php

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\User;
use App\Services\Billing\BillingProvider;
use Livewire\Livewire;
use Tests\Fakes\FakeBillingProvider;

beforeEach(function () {
    $this->billing = new FakeBillingProvider;
    $this->app->instance(BillingProvider::class, $this->billing);
    $this->company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $this->user = User::factory()->forCompany($this->company)->create();
    $this->actingAs($this->user);
});

test('deleting the account stops the payments and closes the company', function () {
    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertRedirect('/');

    $this->assertModelMissing($this->user);
    expect($this->billing->calls)->toBe(['cancelNow'])
        ->and($this->company->refresh()->status)->toBe(CompanyStatus::Cancelled)
        ->and($this->company->cancelled_at)->not->toBeNull();
});

test('nothing is deleted when the payments could not be stopped', function () {
    $this->billing->fails = true;

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasErrors(['password'])
        ->assertNoRedirect();

    $this->assertModelExists($this->user);
    $this->assertAuthenticatedAs($this->user);
    expect($this->company->refresh()->status)->toBe(CompanyStatus::Active);
});

test('the company stays open while a colleague still uses it', function () {
    User::factory()->forCompany($this->company)->create();

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser');

    $this->assertModelMissing($this->user);
    expect($this->billing->calls)->toBe([])
        ->and($this->company->refresh()->status)->toBe(CompanyStatus::Active);
});
