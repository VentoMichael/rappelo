<?php

use App\Enums\CallStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\MessageStatus;
use App\Enums\TestNotification;
use App\Jobs\HandleMissedCall;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create(['phone' => '+32470123456', 'email' => 'dupont@example.com', 'sms_daily_cap' => 100]);
    $this->actingAs(User::factory()->forCompany($this->company)->create());
});

test('a simulated missed call texts the caller and tells the artisan, as often as needed', function () {
    $page = Livewire::test('pages::app.testing')->assertSet('testPhone', '0470 12 34 56');

    $page->call('simulateMissedCall')->call('simulateMissedCall')->assertHasNoErrors();

    expect(Call::query()->pluck('status')->all())->toBe([CallStatus::Texted, CallStatus::Texted])
        ->and(MessageLog::query()->where('template', 'customer_missed_call')->where('is_test', true)->count())->toBe(2)
        ->and(MessageLog::query()->where('template', 'artisan_missed_call_texted')->pluck('channel')->unique()->sort()->values()->all())->toBe(['mail', 'sms'])
        ->and(MessageLog::query()->where('template', 'artisan_missed_call_texted')->where('channel', 'sms')->first()->recipient)->toBe('+32470123456');

    $page->assertSeeHtml('href="'.e(Call::query()->latest('id')->first()->formUrl()).'"');
});

test('a simulated call from a landline or a hidden number asks the artisan to call back', function (string $caller) {
    Livewire::test('pages::app.testing')->set('caller', $caller)->call('simulateMissedCall')->assertHasNoErrors();

    expect(Call::query()->sole()->status)->toBe(CallStatus::NotTexted)
        ->and(MessageLog::query()->pluck('template')->unique()->all())->toBe(['artisan_missed_call_no_sms']);
})->with(['landline', 'hidden']);

test('tests to an invalid mobile are refused', function (string $action) {
    Livewire::test('pages::app.testing')
        ->set('testPhone', '02 123 45 67')
        ->call($action)
        ->assertHasErrors(['testPhone']);

    expect(MessageLog::query()->count())->toBe(0);
})->with(['simulateMissedCall', 'sendTestLead']);

test('tests are limited per hour', function () {
    Queue::fake();
    config(['rappelo.tests_per_hour' => 2]);

    Livewire::test('pages::app.testing')
        ->call('simulateMissedCall')->call('simulateMissedCall')->assertHasNoErrors()
        ->call('simulateMissedCall')->assertHasErrors(['tests']);

    Queue::assertPushed(HandleMissedCall::class, 2);
});

test('a test request reaches the artisan and the client, by SMS or by e-mail', function (string $clientChannel, string $recipient) {
    Livewire::test('pages::app.testing')
        ->set('clientChannel', $clientChannel)
        ->call('sendTestLead', true)
        ->assertHasNoErrors();

    $lead = Lead::query()->sole();
    expect($lead->source)->toBe(LeadSource::Test)->and($lead->is_urgent)->toBeTrue();

    $toClient = MessageLog::query()->where('template', 'customer_lead_received')->sole();
    expect($toClient->channel)->toBe($clientChannel)
        ->and($toClient->recipient)->toBe($recipient)
        ->and(MessageLog::query()->where('template', 'artisan_new_lead')->exists())->toBeTrue();
})->with([['sms', '+32470123456'], ['mail', 'dupont@example.com']]);

test('every message can be sent on demand, and its link works', function (TestNotification $type) {
    Livewire::test('pages::app.testing')->call('sendNotification', $type->value)->assertHasNoErrors();

    $message = MessageLog::query()->latest('id')->firstOrFail();

    if (preg_match('~https?://\S+~', $message->body, $link) === 1) {
        $this->followingRedirects()->get(rtrim($link[0], '.'))->assertOk();
    }

    expect($message->isForClient())->toBe(in_array($type, TestNotification::forClient(), true));
})->with(TestNotification::cases());

test('messages sent on demand reuse one test request, in the state the message describes', function () {
    Livewire::test('pages::app.testing')
        ->call('sendNotification', TestNotification::AppointmentConfirmed->value)
        ->call('sendNotification', TestNotification::SlotsProposed->value);

    $lead = Lead::query()->sole();
    expect($lead->status)->toBe(LeadStatus::SlotsProposed)
        ->and($lead->slotProposals)->not->toBeEmpty()
        ->and($lead->appointment)->toBeNull();
});

test('account e-mails cannot be sent on demand in production', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    Livewire::test('pages::app.testing')
        ->call('sendNotification', TestNotification::PaymentFailed->value)
        ->assertNotFound();
});

test('erasing the tests keeps real clients, requests and other artisans\' tests', function () {
    $knownCustomer = Customer::factory()->for($this->company)->create(['phone' => '+32470123456', 'name' => 'Marie Lambert', 'first_seen_at' => now()->subMonth()]);
    $realLead = Lead::factory()->for($this->company)->create();
    $otherTestLead = Lead::factory()->create(['source' => LeadSource::Test]);

    $page = Livewire::test('pages::app.testing')
        ->call('simulateMissedCall')
        ->call('sendTestLead')
        ->set('clientChannel', 'mail')
        ->call('sendTestLead')
        ->call('sendNotification', TestNotification::PaymentFailed->value);

    expect($knownCustomer->fresh()->name)->toBe('Marie Lambert');

    $page->call('deleteTests');

    expect(Lead::query()->withoutGlobalScopes()->orderBy('id')->pluck('id')->all())->toBe([$realLead->id, $otherTestLead->id])
        ->and($knownCustomer->fresh())->not->toBeNull()
        ->and(Customer::query()->where('email', 'dupont@example.com')->exists())->toBeFalse()
        ->and(Call::query()->count())->toBe(0)
        ->and(MessageLog::query()->count())->toBe(0)
        ->and($this->company->fresh()->sms_used_this_month)->toBe(0);
});

test('erasing the tests keeps the SMS that were really sent, because they count in the quota', function () {
    $this->company->update(['sms_used_this_month' => 1]);
    MessageLog::factory()->for($this->company)->create(['channel' => 'sms', 'is_test' => true, 'provider_id' => 'SM123']);

    Livewire::test('pages::app.testing')->call('deleteTests');

    expect(MessageLog::query()->count())->toBe(1)
        ->and($this->company->fresh()->sms_used_this_month)->toBe(1);
});

test('the message list escapes what clients wrote', function () {
    MessageLog::factory()->for($this->company)->create(['body' => '<script>alert(1)</script> https://rappelo.test/x']);

    Livewire::test('pages::app.testing')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertSeeHtml('href="https://rappelo.test/x"');
});

test('an artisan only sees their own messages', function () {
    MessageLog::factory()->create(['body' => 'Message d\'un autre artisan']);

    Livewire::test('pages::app.testing')->assertDontSee('Message d\'un autre artisan');
});

test('every client message also exists as an e-mail signed by the artisan', function (TestNotification $type) {
    Livewire::test('pages::app.testing')
        ->set('clientChannel', 'mail')
        ->call('sendNotification', $type->value)
        ->assertHasNoErrors();

    $message = MessageLog::query()->sole();
    expect($message->channel)->toBe('mail')
        ->and($message->recipient)->toBe($this->company->email)
        ->and($message->body)->toContain($this->company->name);
})->with(TestNotification::forClient());

test('the artisan reads why an SMS did not leave, in the provider\'s words only while developing', function (string $environment, string $shown, string $hidden) {
    MessageLog::factory()->for($this->company)->create(['status' => MessageStatus::Failed, 'error' => 'no active device']);
    $this->app->detectEnvironment(fn (): string => $environment);

    Livewire::test('pages::app.testing')->assertSee($shown)->assertDontSee($hidden);
})->with([
    'local' => ['local', 'no active device', 'Vérifiez le numéro'],
    'production' => ['production', 'Vérifiez le numéro', 'no active device'],
]);

test('the page says when the SMS are real', function () {
    config(['rappelo.sms_driver' => 'android']);

    Livewire::test('pages::app.testing')->assertSee('Les SMS sont réels')->assertDontSee('Les SMS et les e-mails sont simulés');
});
