<?php

use App\Enums\MessageStatus;
use App\Listeners\LogCompanyNotification;
use App\Models\Appointment;
use App\Models\Call;
use App\Models\Company;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\User;
use App\Notifications\AppointmentBooked;
use App\Notifications\ArtisanNewLead;
use App\Notifications\MissedCallNoSms;
use App\Notifications\MissedCallTexted;
use App\Notifications\RescheduleRequested;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Notifications\Events\NotificationSent;
use Minishlink\WebPush\MessageSentReport;
use NotificationChannels\WebPush\PushSubscription;
use NotificationChannels\WebPush\WebPushChannel;

beforeEach(function () {
    config(['webpush.vapid.public_key' => 'public', 'webpush.vapid.private_key' => 'private']);
    $this->company = Company::factory()->create();
    $this->user = User::factory()->forCompany($this->company)->create();
});

function browserSubscription(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): array
{
    return ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'device-key', 'auth' => 'device-token'], 'encoding' => 'aes128gcm'];
}

test('a device is saved once, and moves to whoever turns notifications on last', function () {
    $colleague = User::factory()->forCompany($this->company)->create();

    $this->actingAs($this->user)->postJson(route('app.push.store'), browserSubscription())->assertNoContent();
    $this->actingAs($this->user)->postJson(route('app.push.store'), browserSubscription())->assertNoContent();
    $this->actingAs($colleague)->postJson(route('app.push.store'), browserSubscription())->assertNoContent();

    expect(PushSubscription::query()->sole()->subscribable->is($colleague))->toBeTrue();
});

test('only the addresses of known push services are accepted', function (string $endpoint) {
    $this->actingAs($this->user)
        ->postJson(route('app.push.store'), browserSubscription($endpoint))
        ->assertJsonValidationErrors('endpoint');

    expect(PushSubscription::query()->count())->toBe(0);
})->with([
    'another host' => 'https://example.com/push',
    'an internal address' => 'https://127.0.0.1/push',
    'a lookalike host' => 'https://fcm.googleapis.com.example.com/push',
    'no encryption' => 'http://fcm.googleapis.com/fcm/send/abc',
]);

test('someone from Rappelo signed in as the artisan cannot take over their notifications', function () {
    $this->actingAs($this->user)
        ->withSession(['impersonator_id' => 1])
        ->postJson(route('app.push.store'), browserSubscription())
        ->assertForbidden();
});

test('turning notifications off only removes the artisan\'s own device', function () {
    $this->user->updatePushSubscription('https://fcm.googleapis.com/fcm/send/mine', 'key', 'token');
    $other = User::factory()->forCompany()->create();
    $other->updatePushSubscription('https://fcm.googleapis.com/fcm/send/other', 'key', 'token');

    $this->actingAs($this->user);
    $this->deleteJson(route('app.push.destroy'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/mine'])->assertNoContent();
    $this->deleteJson(route('app.push.destroy'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/other'])->assertNoContent();

    expect(PushSubscription::query()->sole()->endpoint)->toEndWith('/other');
});

test('push is used once a device of the company is registered', function () {
    $notification = new ArtisanNewLead(Lead::factory()->for($this->company)->create());
    User::factory()->forCompany()->create()->updatePushSubscription('https://fcm.googleapis.com/fcm/send/other', 'key', 'token');

    expect($notification->via($this->company))->not->toContain(WebPushChannel::class);

    $this->user->updatePushSubscription('https://fcm.googleapis.com/fcm/send/mine', 'key', 'token');

    expect($notification->via($this->company))->toContain(WebPushChannel::class)
        ->and($this->company->routeNotificationForWebPush()->sole()->endpoint)->toEndWith('/mine');
});

test('an urgent request stays on screen and opens that request', function () {
    $lead = Lead::factory()->urgent()->for($this->company)->create();

    $message = (new ArtisanNewLead($lead))->toWebPush($this->company);

    expect($message->toArray())->toMatchArray(['requireInteraction' => true, 'data' => ['url' => route('app.leads.show', $lead)]])
        ->and($message->getOptions()['urgency'])->toBe('high');
});

test('the journal tells whether the push service accepted the notification', function (bool $accepted, MessageStatus $status) {
    $lead = Lead::factory()->for($this->company)->create();
    $report = new MessageSentReport(new Request('POST', 'https://fcm.googleapis.com/fcm/send/abc'), new Response($accepted ? 201 : 410), $accepted);

    (new LogCompanyNotification)->handle(new NotificationSent($this->company, new ArtisanNewLead($lead), WebPushChannel::class, [$report]));

    $message = MessageLog::query()->sole();
    expect($message->channel)->toBe('push')
        ->and($message->status)->toBe($status)
        ->and($message->body)->toContain(route('app.leads.show', $lead));
})->with([[true, MessageStatus::Sent], [false, MessageStatus::Failed]]);

test('the artisan learns at once whether a test notification reached their devices', function (array $accepted, int $sent) {
    $reports = array_map(fn (bool $isAccepted) => new MessageSentReport(new Request('POST', 'https://fcm.googleapis.com/fcm/send/abc'), new Response($isAccepted ? 201 : 410), $isAccepted, 'Gone'), $accepted);
    $this->mock(WebPushChannel::class)->shouldReceive('send')->once()->andReturn($reports);
    $this->user->updatePushSubscription('https://fcm.googleapis.com/fcm/send/mine', 'key', 'token');

    $this->actingAs($this->user)->postJson(route('app.push.test'))->assertOk()->assertExactJson(['sent' => $sent]);
})->with([
    'one of two devices' => [[true, false], 1],
    'refused everywhere' => [[false], 0],
]);

test('every notification on the phone opens the page where the artisan can act', function (Closure $notification, Closure $url) {
    $lead = Lead::factory()->for($this->company)->create();
    $call = Call::factory()->for($this->company)->create();
    $appointment = Appointment::factory()->for($lead)->create();

    $push = $notification($lead, $call, $appointment)->toWebPush($this->company)->toArray();

    expect($push['title'])->not->toBeEmpty()
        ->and($push['body'])->not->toBeEmpty()
        ->and($push['data']['url'])->toBe($url($lead));
})->with([
    'missed call, texted' => [fn (Lead $lead, Call $call) => new MissedCallTexted($call), fn (Lead $lead) => route('app.leads')],
    'missed call to return' => [fn (Lead $lead, Call $call) => new MissedCallNoSms($call), fn (Lead $lead) => route('app.leads')],
    'appointment booked' => [fn (Lead $lead, Call $call, Appointment $appointment) => new AppointmentBooked($appointment), fn (Lead $lead) => route('app.leads.show', $lead)],
    'client wants another time' => [fn (Lead $lead) => new RescheduleRequested($lead), fn (Lead $lead) => route('app.leads.show', $lead)],
]);
