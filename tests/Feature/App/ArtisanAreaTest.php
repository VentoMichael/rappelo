<?php

use App\Jobs\HandleMissedCall;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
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

test('an artisan simulates a missed call to their own mobile, a few times an hour at most', function () {
    Queue::fake();
    $user = User::factory()->forCompany(Company::factory()->create(['phone' => '+32470123456']))->create();
    $this->actingAs($user);

    $page = Livewire::test('pages::app.integration')->assertSet('testPhone', '0470 12 34 56');

    $page->call('simulateMissedCall')->call('simulateMissedCall')->call('simulateMissedCall')->assertHasNoErrors();
    $page->call('simulateMissedCall')->assertHasErrors(['testPhone']);

    Queue::assertPushed(HandleMissedCall::class, 3);
    Queue::assertPushed(HandleMissedCall::class, fn (HandleMissedCall $job): bool => $job->from === '+32470123456' && $job->company->is($user->company));
});

test('the missed call simulator refuses a landline', function () {
    Queue::fake();
    $this->actingAs(User::factory()->forCompany()->create());

    Livewire::test('pages::app.integration')
        ->set('testPhone', '02 123 45 67')
        ->call('simulateMissedCall')
        ->assertHasErrors(['testPhone']);

    Queue::assertNothingPushed();
});
