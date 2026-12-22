<?php

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Livewire\Livewire;

test('every artisan page renders', function (string $route) {
    $user = User::factory()->forCompany()->create();
    Lead::factory()->for($user->company)->create();

    $this->actingAs($user)->get(route($route))->assertOk();
})->with(['app.leads', 'app.agenda', 'app.customers', 'app.settings', 'app.integration', 'app.subscription']);

test('a suspended artisan is sent to the subscription page', function () {
    $user = User::factory()->forCompany(Company::factory()->suspended()->create())->create();

    $this->actingAs($user)->get(route('app.leads'))->assertRedirect(route('app.subscription'));
    $this->actingAs($user)->get(route('app.subscription'))->assertOk()->assertSee('Votre service est en pause');
});

test('the integration page gives the call forwarding code and the form links', function () {
    $company = Company::factory()->create(['slug' => 'plomberie-dupont', 'twilio_number' => '+3242000000']);

    $this->actingAs(User::factory()->forCompany($company)->create())
        ->get(route('app.integration'))
        ->assertSee('**61*+3242000000#')
        ->assertSee('/d/plomberie-dupont?src=facebook')
        ->assertSee('data-artisan=&quot;plomberie-dupont&quot;', false)
        ->assertSee('<svg', false);
});

test('the customer export only contains the artisan\'s own clients', function () {
    $user = User::factory()->forCompany()->create();
    $own = Customer::factory()->for($user->company)->create(['name' => 'Client Maison']);
    $foreign = Customer::factory()->create(['name' => 'Client Ailleurs']);

    $content = $this->actingAs($user)->get(route('app.export.customers'))->assertOk()->streamedContent();

    expect($content)->toContain($own->name)->not->toContain($foreign->name);
});

test('settings save the opening hours, zone and service types', function () {
    $user = User::factory()->forCompany()->create();
    $this->actingAs($user);

    Livewire::test('pages::app.settings')
        ->set('postcodes', '4000, 4020')
        ->set('hours.1', ['open' => true, 'start' => '07:30', 'end' => '16:00'])
        ->call('addServiceType')
        ->set('serviceTypes.0.label', 'Débouchage')
        ->set('serviceTypes.0.questions', "L'eau remonte-t-elle ?\n\n")
        ->call('save')
        ->assertHasNoErrors();

    $company = $user->company->fresh();
    expect($company->postcodes)->toBe(['4000', '4020'])
        ->and($company->availabilityRules()->where('weekday', 1)->sole()->start_time)->toStartWith('07:30')
        ->and($company->serviceTypes()->sole()->triage_questions)->toBe(['L\'eau remonte-t-elle ?']);
});

test('settings refuse an end time before the start time', function () {
    $this->actingAs(User::factory()->forCompany()->create());

    Livewire::test('pages::app.settings')
        ->set('hours.2', ['open' => true, 'start' => '17:00', 'end' => '08:00'])
        ->call('save')
        ->assertHasErrors(['hours.2.end']);
});

test('an artisan writes their own missed call SMS, which must keep the form link', function () {
    $user = User::factory()->forCompany(Company::factory()->create(['name' => 'Plomberie Dupont']))->create();
    $this->actingAs($user);

    Livewire::test('pages::app.settings')
        ->set('missedCallSms', 'Désolé, je suis sur un chantier.')
        ->call('save')
        ->assertHasErrors(['missedCallSms']);

    Livewire::test('pages::app.settings')
        ->set('missedCallSms', '{entreprise} vous rappelle vite. Expliquez-moi tout ici : {lien}')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->company->fresh()->missedCallSms('https://rappelo.test/d/x'))
        ->toBe('Plomberie Dupont vous rappelle vite. Expliquez-moi tout ici : https://rappelo.test/d/x En cas de danger immédiat : 112.');
});

test('a user without a company sees nobody\'s requests', function () {
    Lead::factory()->create();

    $this->actingAs(User::factory()->create());
    expect(Lead::query()->count())->toBe(0);

    $this->actingAs(User::factory()->create(['is_admin' => true]));
    expect(Lead::query()->count())->toBe(1);
});

test('an ended trial is not presented as a failed payment', function () {
    $user = User::factory()->forCompany(Company::factory()->create(['status' => CompanyStatus::PastDue, 'grace_ends_at' => now()->addDays(5)]))->create();

    $this->actingAs($user)->get(route('app.leads'))
        ->assertSee('Votre essai gratuit est terminé')
        ->assertDontSee('Votre dernier paiement n\'est pas passé');
});
