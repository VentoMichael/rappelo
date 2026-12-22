<?php

use App\Enums\CallerType;
use App\Enums\CallStatus;
use App\Jobs\HandleMissedCall;
use App\Models\Call;
use App\Models\Company;
use App\Models\MessageLog;
use App\Notifications\MissedCallFollowUp;
use App\Notifications\MissedCallNoSms;
use App\Notifications\MissedCallTexted;
use App\Services\Sms\SmsFailed;
use App\Services\Sms\SmsGateway;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

test('a Belgian mobile caller receives the SMS with the form link and the artisan is told', function () {
    Notification::fake();
    $company = Company::factory()->create();

    (new HandleMissedCall($company, '+32478112233', 'CA1'))->handle();

    $call = Call::query()->sole();
    expect($call->status)->toBe(CallStatus::Texted)
        ->and($call->from_type)->toBe(CallerType::Mobile)
        ->and($call->sms_sent_at)->not->toBeNull();

    Notification::assertSentOnDemand(MissedCallFollowUp::class, function (MissedCallFollowUp $notification, array $channels, AnonymousNotifiable $notifiable) use ($call) {
        return $notifiable->routes['sms'] === '+32478112233'
            && str_contains($notification->toSms($notifiable)->body, $call->formUrl());
    });
    Notification::assertSentTo($company, MissedCallTexted::class);
});

test('a landline caller gets no SMS and the artisan is asked to call back', function () {
    Notification::fake();
    $company = Company::factory()->create();

    (new HandleMissedCall($company, '+3242345678', 'CA1'))->handle();

    expect(Call::query()->sole()->status)->toBe(CallStatus::NotTexted);
    Notification::assertNothingSentTo(new AnonymousNotifiable);
    Notification::assertSentTo($company, MissedCallNoSms::class);
});

test('a hidden number is recorded as such', function () {
    Notification::fake();
    $company = Company::factory()->create();

    (new HandleMissedCall($company, 'anonymous', 'CA1'))->handle();

    $call = Call::query()->sole();
    expect($call->from_type)->toBe(CallerType::Hidden)
        ->and($call->from_number)->toBeNull();
    Notification::assertSentTo($company, MissedCallNoSms::class);
});

test('the same caller is texted at most once per 24 hours', function () {
    Notification::fake();
    $company = Company::factory()->create();
    Call::factory()->for($company)->create(['from_number' => '+32478112233', 'sms_sent_at' => now()->subHours(3)]);

    (new HandleMissedCall($company, '+32478112233', 'CA2'))->handle();

    expect(Call::query()->where('provider_call_sid', 'CA2')->sole()->status)->toBe(CallStatus::AlreadyTexted);
    Notification::assertSentOnDemandTimes(MissedCallFollowUp::class, 0);
});

test('no SMS is sent once the monthly quota is used up', function () {
    Notification::fake();
    $company = Company::factory()->create(['sms_quota' => 100, 'sms_used_this_month' => 100]);

    (new HandleMissedCall($company, '+32478112233', 'CA1'))->handle();

    expect(Call::query()->sole()->status)->toBe(CallStatus::Blocked);
    Notification::assertSentOnDemandTimes(MissedCallFollowUp::class, 0);
    Notification::assertSentTo($company, MissedCallNoSms::class);
});

test('no SMS is sent once the daily cap is reached', function () {
    Notification::fake();
    $company = Company::factory()->create(['sms_daily_cap' => 2]);
    MessageLog::factory()->for($company)->count(2)->create();

    (new HandleMissedCall($company, '+32478112233', 'CA1'))->handle();

    Notification::assertSentOnDemandTimes(MissedCallFollowUp::class, 0);
});

test('a suspended artisan\'s call is recorded without any message', function () {
    Notification::fake();
    $company = Company::factory()->suspended()->create();

    (new HandleMissedCall($company, '+32478112233', 'CA1'))->handle();

    expect(Call::query()->count())->toBe(1);
    Notification::assertNothingSent();
});

test('a webhook retried by Twilio does not text the caller twice', function () {
    Notification::fake();
    $company = Company::factory()->create();

    (new HandleMissedCall($company, '+32478112233', 'CA1'))->handle();
    (new HandleMissedCall($company, '+32478112233', 'CA1'))->handle();

    expect(Call::query()->count())->toBe(1);
    Notification::assertSentOnDemandTimes(MissedCallFollowUp::class, 1);
});

test('the artisan is asked to call back when the SMS provider refuses the SMS', function () {
    $this->mock(SmsGateway::class)->shouldReceive('send')->andThrow(new SmsFailed('Unverified number'));
    $company = Company::factory()->create(['notify_via_sms' => false]);

    (new HandleMissedCall($company, '+32478112233', 'CA1'))->handle();

    expect(Call::query()->sole()->status)->toBe(CallStatus::NotTexted)
        ->and(MessageLog::query()->pluck('template')->all())->toBe(['customer_missed_call', 'artisan_missed_call_no_sms']);
});

test('a simulated call neither waits for nor starts the 24 hour pause of a real caller', function () {
    Notification::fake();
    $company = Company::factory()->create();

    foreach (['TEST-1', 'CA1', 'TEST-2', 'CA2'] as $callSid) {
        (new HandleMissedCall($company, '+32478112233', $callSid))->handle();
    }

    expect(Call::query()->orderBy('id')->pluck('status')->all())
        ->toBe([CallStatus::Texted, CallStatus::Texted, CallStatus::Texted, CallStatus::AlreadyTexted]);
});

test('a call whose handling crashed before the SMS is handled again', function () {
    Notification::fake();
    $company = Company::factory()->create();
    Call::factory()->for($company)->create(['provider_call_sid' => 'CA1', 'from_number' => '+32478112233', 'status' => CallStatus::Received, 'sms_sent_at' => null]);

    (new HandleMissedCall($company, '+32478112233', 'CA1'))->handle();

    expect(Call::query()->sole()->status)->toBe(CallStatus::Texted);
});
