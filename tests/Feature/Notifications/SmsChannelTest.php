<?php

use App\Enums\MessageStatus;
use App\Models\Call;
use App\Models\Company;
use App\Models\MessageLog;
use App\Models\RappeloNumber;
use App\Notifications\MissedCallFollowUp;
use App\Services\Sms\SmsFailed;
use App\Services\Sms\SmsGateway;
use Illuminate\Support\Facades\Notification;

/**
 * Records the SMS instead of sending them.
 */
class FakeSmsGateway implements SmsGateway
{
    /** @var list<array{from: string, to: string, body: string}> */
    public array $sent = [];

    public bool $fails = false;

    public function send(string $from, string $to, string $body): string
    {
        if ($this->fails) {
            throw new SmsFailed('Provider down');
        }

        $this->sent[] = compact('from', 'to', 'body');

        return 'SM'.count($this->sent);
    }
}

beforeEach(function () {
    $this->gateway = new FakeSmsGateway;
    $this->app->instance(SmsGateway::class, $this->gateway);
});

test('an SMS is sent from the artisan\'s number, logged with the cost of its two parts and counted in the quota', function () {
    $company = Company::factory()->create(['name' => 'Plomberie Dupont', 'slug' => 'plomberie-dupont', 'twilio_number' => '+3242000000', 'sms_used_this_month' => 3]);
    $call = Call::factory()->for($company)->create();

    Notification::route('sms', '0478 11 22 33')->notifyNow(new MissedCallFollowUp($call));

    expect($this->gateway->sent)->toHaveCount(1)
        ->and($this->gateway->sent[0]['from'])->toBe('+3242000000')
        ->and($this->gateway->sent[0]['to'])->toBe('+32478112233')
        ->and($company->fresh()->sms_used_this_month)->toBe(4);

    $log = MessageLog::query()->sole();
    expect($log->status)->toBe(MessageStatus::Sent)
        ->and($log->provider_id)->toBe('SM1')
        ->and($log->template)->toBe('customer_missed_call')
        ->and((float) $log->cost)->toBe(2 * config('rappelo.sms_cost'));
});

test('an SMS to a non Belgian mobile is blocked and logged', function () {
    $call = Call::factory()->create();

    Notification::route('sms', '+33612345678')->notifyNow(new MissedCallFollowUp($call));

    expect($this->gateway->sent)->toBeEmpty()
        ->and(MessageLog::query()->sole()->status)->toBe(MessageStatus::Blocked);
});

test('the global switch stops every SMS', function () {
    config(['rappelo.sms_enabled' => false]);
    $call = Call::factory()->create();

    Notification::route('sms', '+32478112233')->notifyNow(new MissedCallFollowUp($call));

    expect($this->gateway->sent)->toBeEmpty()
        ->and(MessageLog::query()->sole()->status)->toBe(MessageStatus::Blocked);
});

test('a provider failure is logged and rethrown so the queue retries', function () {
    $this->gateway->fails = true;
    $call = Call::factory()->create();

    expect(fn () => Notification::route('sms', '+32478112233')->notifyNow(new MissedCallFollowUp($call)))
        ->toThrow(SmsFailed::class);

    expect(MessageLog::query()->sole()->status)->toBe(MessageStatus::Failed)
        ->and($call->company->fresh()->sms_used_this_month)->toBe(0);
});

test('a new account texts nobody before its phone is confirmed', function () {
    $call = Call::factory()->for(Company::factory()->newlyRegistered())->create();

    Notification::route('sms', '+32478112233')->notifyNow(new MissedCallFollowUp($call));

    expect($this->gateway->sent)->toBeEmpty()
        ->and(MessageLog::query()->sole()->status)->toBe(MessageStatus::Blocked);
});

test('an artisan whose number only takes calls texts from the shared number', function () {
    config(['rappelo.sms_from' => '+32460000000']);
    $company = Company::factory()->create(['twilio_number' => '+3242000000']);
    RappeloNumber::query()->update(['can_send_sms' => false]);

    Notification::route('sms', '+32478112233')->notifyNow(new MissedCallFollowUp(Call::factory()->for($company)->create()));

    expect($this->gateway->sent[0]['from'])->toBe('+32460000000');
});
