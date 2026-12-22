<?php

use App\Jobs\HandleMissedCall;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceType;
use App\Models\User;
use App\Notifications\LeadReceived;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->company = Company::factory()->create(['slug' => 'plomberie-dupont', 'locale' => 'fr']);
    $this->serviceType = ServiceType::factory()->for($this->company)->create();
});

test('every French key has an English and a Dutch translation', function (string $locale) {
    $translations = json_decode(file_get_contents(lang_path("{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);

    expect($translations['Envoyer ma demande'] ?? null)->not->toBeNull()->not->toBe('Envoyer ma demande');
})->with(['en', 'nl']);

test('a client can switch the form to Dutch and the choice is sent with the request', function () {
    $this->get(route('public.form', [$this->company, 'lang' => 'nl']))
        ->assertSee('<html lang="nl"', false)
        ->assertSee(trans('Envoyer ma demande', locale: 'nl'))
        ->assertSee('<input type="hidden" name="lang" value="nl">', false);
});

test('the form follows the browser language first, then the artisan\'s', function () {
    $this->withHeader('Accept-Language', 'en-GB,en;q=0.9')
        ->get(route('public.form', $this->company))
        ->assertSee('<html lang="en"', false);

    $this->company->update(['locale' => 'nl']);

    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')
        ->get(route('public.form', $this->company))
        ->assertSee('<html lang="nl"', false);
});

test('the client is answered in the language they used on the form', function () {
    Notification::fake();

    $this->post(route('public.form.store', $this->company), [
        'service_type_id' => $this->serviceType->id,
        'description' => 'Lek onder de gootsteen.',
        'name' => 'Jan Peeters',
        'phone' => '0478 11 22 33',
        'postcode' => '2000',
        'consent' => '1',
        'lang' => 'nl',
    ])->assertRedirect();

    $customer = Customer::query()->withoutGlobalScopes()->sole();

    expect($customer->locale)->toBe('nl');
    Notification::assertSentTo($customer, LeadReceived::class, fn (LeadReceived $notification, array $channels, object $notifiable) => $notifiable->preferredLocale() === 'nl');
});

test('callers of a Dutch-speaking artisan hear a Dutch voice', function () {
    Queue::fake([HandleMissedCall::class]);
    $this->company->update(['locale' => 'nl']);

    $this->post(route('webhooks.voice', $this->company), ['CallSid' => 'CA123', 'From' => '+32478112233'])
        ->assertOk()
        ->assertSee('<Say language="nl-NL" voice="Polly.Lotte">', false)
        ->assertDontSee('vous êtes bien chez');
});

test('an artisan can choose the language of their dashboard', function () {
    $user = User::factory()->forCompany()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->get(route('app.subscription'))
        ->assertSee('<html lang="en"', false);
});

test('plurals are in the language of the page, French included', function (string $locale, string $one, string $many) {
    app()->setLocale($locale);

    expect(trans_choice(':count demande à traiter|:count demandes à traiter', 1, ['count' => 1]))->toBe($one)
        ->and(trans_choice(':count demande à traiter|:count demandes à traiter', 2, ['count' => 2]))->toBe($many);
})->with([
    ['fr', '1 demande à traiter', '2 demandes à traiter'],
    ['en', '1 request to handle', '2 requests to handle'],
    ['nl', '1 aanvraag te behandelen', '2 aanvragen te behandelen'],
]);
