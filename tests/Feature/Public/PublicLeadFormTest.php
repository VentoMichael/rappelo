<?php

use App\Enums\CallStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Jobs\RemindArtisanOfUrgentLead;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\ServiceType;
use App\Notifications\ArtisanNewLead;
use App\Notifications\LeadReceived;
use App\Services\Turnstile;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<string, mixed>
 */
function leadPayload(ServiceType $serviceType, array $overrides = []): array
{
    return [
        'service_type_id' => $serviceType->id,
        'description' => 'Fuite sous l\'évier.',
        'name' => 'Marie Lambert',
        'phone' => '0478 11 22 33',
        'postcode' => '4100',
        'consent' => '1',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->company = Company::factory()->create(['slug' => 'plomberie-dupont']);
    $this->serviceType = ServiceType::factory()->for($this->company)->create([
        'triage_questions' => ['L\'eau coule-t-elle encore ?'],
    ]);
});

test('the form shows the safety numbers and sets no session cookie', function () {
    $this->get(route('public.form', $this->company))
        ->assertOk()
        ->assertSee('112')
        ->assertSee('0800 87 087')
        ->assertSee($this->serviceType->label)
        ->assertCookieMissing(config('session.cookie'));
});

test('a client sends a request with photos and both sides are notified', function () {
    Notification::fake();
    Storage::fake('local');

    $response = $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, [
        'src' => 'facebook',
        'triage' => ['Oui'],
        'photos' => [UploadedFile::fake()->image('fuite.jpg')],
    ]));

    $lead = Lead::query()->sole();
    $response->assertRedirect(route('tracking.show', ['token' => $lead->public_token, 'nouveau' => 1]));

    expect($lead->status)->toBe(LeadStatus::New)
        ->and($lead->source)->toBe(LeadSource::Facebook)
        ->and($lead->triage_answers)->toBe(['L\'eau coule-t-elle encore ?' => 'Oui'])
        ->and($lead->customer->phone)->toBe('+32478112233')
        ->and($lead->photos)->toHaveCount(1);

    Storage::disk('local')->assertExists($lead->photos->first()->path);
    Notification::assertSentTo($this->company, ArtisanNewLead::class);
    Notification::assertSentTo($lead->customer, LeadReceived::class);
});

test('a returning client is recognised by phone number', function () {
    Notification::fake();
    $customer = Customer::factory()->for($this->company)->create(['phone' => '+32478112233']);

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType))->assertRedirect();

    expect(Customer::query()->count())->toBe(1)
        ->and(Lead::query()->sole()->customer_id)->toBe($customer->id);
});

test('an urgent request schedules a repeat alert to the artisan', function () {
    Notification::fake();
    Queue::fake([RemindArtisanOfUrgentLead::class]);

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['is_urgent' => '1']))->assertRedirect();

    expect(Lead::query()->sole()->is_urgent)->toBeTrue();
    Queue::assertPushed(RemindArtisanOfUrgentLead::class);
});

test('urgency is ignored when the artisan does not accept urgent requests', function () {
    Notification::fake();
    $this->company->update(['accepts_urgent' => false]);

    $this->get(route('public.form', $this->company))->assertSee('ne fait pas d\'interventions urgentes');

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['is_urgent' => '1']))->assertRedirect();

    expect(Lead::query()->sole()->is_urgent)->toBeFalse();
});

test('the form is re-shown with French messages when required fields are missing', function () {
    Notification::fake();

    $this->post(route('public.form.store', $this->company), ['consent' => '0'])
        ->assertStatus(422)
        ->assertSee('Décrivez votre demande en quelques mots.')
        ->assertSee('Indiquez un numéro de téléphone ou une adresse e-mail.')
        ->assertSee('Indiquez votre code postal.')
        ->assertSee('Merci d&#039;accepter', false);

    expect(Lead::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

test('a service type of another artisan is rejected', function () {
    $otherServiceType = ServiceType::factory()->create();

    $this->post(route('public.form.store', $this->company), leadPayload($otherServiceType))
        ->assertStatus(422)
        ->assertSee('Choisissez le type d&#039;intervention.', false);
});

test('a filled honeypot pretends success without creating anything', function () {
    Notification::fake();

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['website' => 'spam.example']))
        ->assertOk()
        ->assertSee('Demande bien envoyée');

    expect(Lead::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

test('with Turnstile configured, a request failing the robot check is refused and a passing one is accepted', function () {
    Notification::fake();
    config(['rappelo.turnstile.site_key' => 'site-key', 'rappelo.turnstile.secret' => 'secret-key']);
    Http::fake([Turnstile::VERIFY_URL => Http::sequence()
        ->push(['success' => false])
        ->push(['success' => true])]);

    $this->get(route('public.form', $this->company))->assertSee('data-sitekey="site-key"', false);

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['cf-turnstile-response' => 'bad']))
        ->assertUnprocessable()
        ->assertSee('anti-robot');
    expect(Lead::query()->count())->toBe(0);

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['cf-turnstile-response' => 'good']))
        ->assertRedirect();
    expect(Lead::query()->count())->toBe(1);
    Http::assertSent(fn (HttpRequest $request): bool => $request['secret'] === 'secret-key' && $request['response'] === 'good');
});

test('a request without the Turnstile token is refused without asking Cloudflare', function () {
    config(['rappelo.turnstile.site_key' => 'site-key', 'rappelo.turnstile.secret' => 'secret-key']);
    Http::fake();

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType))->assertUnprocessable();

    Http::assertNothingSent();
});

test('the form still works when Cloudflare cannot be reached', function () {
    Notification::fake();
    config(['rappelo.turnstile.site_key' => 'site-key', 'rappelo.turnstile.secret' => 'secret-key']);
    Http::fake([Turnstile::VERIFY_URL => Http::failedConnection()]);

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['cf-turnstile-response' => 'token']))
        ->assertRedirect();

    expect(Lead::query()->count())->toBe(1);
});

test('a suspended artisan only shows their phone number', function () {
    $company = Company::factory()->suspended()->create();

    $this->get(route('public.form', $company))
        ->assertOk()
        ->assertSee($company->formattedPhone())
        ->assertDontSee('Envoyer ma demande');

    $this->post(route('public.form.store', $company), leadPayload($this->serviceType))->assertNotFound();
});

test('the link from a missed call prefills the phone and links the call to the request', function () {
    Notification::fake();
    $call = Call::factory()->for($this->company)->create(['from_number' => '+32478112233']);

    $this->get(route('public.form', ['company' => $this->company, 'appel' => $call->public_token]))
        ->assertSee('value="0478 11 22 33"', false);

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['appel' => $call->public_token]))->assertRedirect();

    $lead = Lead::query()->sole();
    expect($lead->source)->toBe(LeadSource::Call)
        ->and($lead->call_id)->toBe($call->id)
        ->and($call->fresh()->status)->toBe(CallStatus::Converted);
});

test('only the embed form can be framed by other sites', function () {
    $this->get(route('public.form', $this->company))
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");

    $this->get(route('public.embed', $this->company))
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' *");

    $this->company->update(['allowed_embed_domains' => ['www.plomberie-dupont.be']]);

    $this->get(route('public.embed', $this->company))
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://www.plomberie-dupont.be");
});

test('the embed form answers with a thank-you page instead of redirecting', function () {
    Notification::fake();

    $this->post(route('public.embed.store', $this->company), leadPayload($this->serviceType))
        ->assertOk()
        ->assertSee('Demande bien envoyée')
        ->assertSee(Lead::query()->sole()->trackingUrl());
});

test('knowing a client\'s e-mail or phone is not enough to redirect their messages', function () {
    Notification::fake();
    $client = Customer::factory()->for($this->company)->create(['phone' => '+32478112233', 'email' => 'marie@example.com']);

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['phone' => '0499 99 99 99', 'email' => 'marie@example.com']));
    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['phone' => '0478 11 22 33', 'email' => 'intrus@example.com']));

    expect($client->refresh())
        ->phone->toBe('+32478112233')
        ->email->toBe('marie@example.com');
});

test('the form cannot be used to flood one person with messages', function () {
    Notification::fake();
    foreach (range(1, 5) as $attempt) {
        $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['description' => "Demande {$attempt}"]))->assertRedirect();
    }

    $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType, ['phone' => '+32 478 11 22 33']))
        ->assertTooManyRequests()
        ->assertSee('Plusieurs demandes viennent déjà d\'être envoyées');

    expect(Lead::query()->count())->toBe(5);
});

test('the same request sent twice reaches the artisan once', function () {
    Notification::fake();

    $first = $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType));
    $second = $this->post(route('public.form.store', $this->company), leadPayload($this->serviceType));

    expect(Lead::query()->count())->toBe(1)
        ->and($second->headers->get('Location'))->toBe($first->headers->get('Location'));
    Notification::assertSentToTimes($this->company, ArtisanNewLead::class, 1);
});
