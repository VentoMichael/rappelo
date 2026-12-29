<?php

use App\Jobs\HandleMissedCall;
use App\Models\Company;
use Illuminate\Support\Facades\Queue;

test('a forwarded call gets a spoken message and queues the missed call handling', function () {
    Queue::fake([HandleMissedCall::class]);
    $company = Company::factory()->create(['name' => 'Plomberie Dupont']);

    $this->post(route('webhooks.voice', $company), ['CallSid' => 'CA123', 'From' => '+32478112233'])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/xml; charset=UTF-8')
        ->assertSee('<Say language="fr-FR"', false)
        ->assertSee('Plomberie Dupont')
        ->assertSee('112');

    Queue::assertPushed(HandleMissedCall::class, fn (HandleMissedCall $job) => $job->company->is($company)
        && $job->from === '+32478112233'
        && $job->callSid === 'CA123');
});

test('a suspended artisan\'s callers only hear the artisan\'s number', function () {
    Queue::fake([HandleMissedCall::class]);
    $company = Company::factory()->suspended()->create(['phone' => '+32470123456']);

    $this->post(route('webhooks.voice', $company), ['CallSid' => 'CA123', 'From' => '+32478112233'])
        ->assertOk()
        ->assertSee('0470 12 34 56')
        ->assertDontSee('recevoir un SMS');
});

test('a request without a valid Twilio signature is rejected when a token is configured', function () {
    Queue::fake([HandleMissedCall::class]);
    config(['services.twilio.auth_token' => 'secret-token']);
    $company = Company::factory()->create();

    $this->post(route('webhooks.voice', $company), ['CallSid' => 'CA123', 'From' => '+32478112233'], ['X-Twilio-Signature' => 'forged'])
        ->assertForbidden();

    Queue::assertNothingPushed();
});

test('a request signed by Twilio is accepted', function () {
    Queue::fake([HandleMissedCall::class]);
    config(['services.twilio.auth_token' => 'secret-token']);
    $company = Company::factory()->create();
    $url = route('webhooks.voice', $company);
    $signature = base64_encode(hash_hmac('sha1', $url.'CallSidCA123From+32478112233', 'secret-token', true));

    $this->post($url, ['From' => '+32478112233', 'CallSid' => 'CA123'], ['X-Twilio-Signature' => $signature])
        ->assertOk();

    Queue::assertPushed(HandleMissedCall::class);
});

test('the shared address finds the artisan by the number that was called', function () {
    Queue::fake([HandleMissedCall::class]);
    Company::factory()->create(['twilio_number' => '+32460000001']);
    $called = Company::factory()->create(['name' => 'Toitures Renard', 'twilio_number' => '+32460000002']);

    $this->post(route('webhooks.voice.shared'), ['CallSid' => 'CA123', 'From' => '+32478112233', 'To' => '+32460000002'])
        ->assertOk()
        ->assertSee('Toitures Renard');

    Queue::assertPushed(HandleMissedCall::class, fn (HandleMissedCall $job) => $job->company->is($called));
});

test('a call to a number nobody has anymore names no artisan', function (?string $to) {
    Queue::fake([HandleMissedCall::class]);
    Company::factory()->create(['name' => 'Toitures Renard']);

    $this->post(route('webhooks.voice.shared'), ['CallSid' => 'CA123', 'From' => '+32478112233', 'To' => $to])
        ->assertOk()
        ->assertSee('Ce numéro n&#039;est plus attribué', false)
        ->assertDontSee('Toitures Renard');

    Queue::assertNothingPushed();
})->with(['+32460000009', null]);

test('the shared address also refuses a request that Twilio did not sign', function () {
    config(['services.twilio.auth_token' => 'secret-token']);

    $this->post(route('webhooks.voice.shared'), ['To' => '+32460000001'], ['X-Twilio-Signature' => 'forged'])->assertForbidden();
});
