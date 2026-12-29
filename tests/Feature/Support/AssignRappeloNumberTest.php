<?php

use App\Actions\Companies\AssignRappeloNumber;
use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\RappeloNumber;
use App\Models\User;
use App\Notifications\Billing\NumberActivated;
use App\Notifications\RappeloNumbersLow;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

test('an artisan receives the oldest free number and is told', function () {
    [$first] = RappeloNumber::factory()->count(2)->create();
    $company = Company::factory()->create();

    expect(app(AssignRappeloNumber::class)->handle($company))->toBeTrue()
        ->and($company->fresh()->twilio_number)->toBe($first->number);
    Notification::assertSentTo($company, NumberActivated::class);
});

test('no number goes to an artisan who may not have one', function (array $attributes) {
    RappeloNumber::factory()->create();
    $company = Company::factory()->create($attributes);

    expect(app(AssignRappeloNumber::class)->handle($company))->toBeFalse()
        ->and($company->fresh()->twilio_number)->toBeNull();
})->with([
    'phone not confirmed' => [['verified_phone' => null]],
    'suspended' => [['status' => CompanyStatus::Suspended]],
    'cancelled' => [['status' => CompanyStatus::Cancelled]],
]);

test('a number given back rests before it serves another artisan', function () {
    $former = Company::factory()->create(['twilio_number' => '+32460000001']);
    $former->update(['twilio_number' => null, 'status' => CompanyStatus::Cancelled]);
    $company = Company::factory()->create();

    expect(app(AssignRappeloNumber::class)->handle($company))->toBeFalse();

    $this->travel(config('rappelo.numbers.rest_days') + 1)->days();

    expect(app(AssignRappeloNumber::class)->handle($company))->toBeTrue()
        ->and($company->fresh()->twilio_number)->toBe('+32460000001');
});

test('waiting artisans are served first come first served, as far as the stock goes', function () {
    [$first, $second] = Company::factory()->count(2)->create();
    RappeloNumber::factory()->create();

    $this->artisan('rappelo:assign-numbers')->assertSuccessful();

    expect($first->fresh()->twilio_number)->not->toBeNull()
        ->and($second->fresh()->twilio_number)->toBeNull();
});

test('admins are warned once a day when the stock is empty', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    [$first, $second] = Company::factory()->count(2)->create();

    app(AssignRappeloNumber::class)->handle($first);
    app(AssignRappeloNumber::class)->handle($second);

    Notification::assertSentToTimes($admin, RappeloNumbersLow::class, 1);
    Notification::assertSentTo($admin, RappeloNumbersLow::class, fn (RappeloNumbersLow $notification): bool => $notification->waiting === 2);
});

test('admins hear nothing while enough numbers are left', function () {
    User::factory()->create(['is_admin' => true]);
    RappeloNumber::factory()->count(config('rappelo.numbers.low_stock') + 2)->create();

    app(AssignRappeloNumber::class)->handle(Company::factory()->create());

    Notification::assertNotSentTo(User::query()->sole(), RappeloNumbersLow::class);
});
