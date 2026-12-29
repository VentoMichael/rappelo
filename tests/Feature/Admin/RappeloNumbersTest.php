<?php

use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\RappeloNumbers\Pages\ListRappeloNumbers;
use App\Models\Company;
use App\Models\RappeloNumber;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

test('added numbers go straight to the artisans who wait', function () {
    $company = Company::factory()->create();

    Livewire::test(ListRappeloNumbers::class)
        ->callAction('addNumbers', data: ['numbers' => "0460 00 00 01\n+32460000002", 'can_send_sms' => true])
        ->assertHasNoFormErrors();

    expect(RappeloNumber::query()->pluck('number')->all())->toBe(['+32460000001', '+32460000002'])
        ->and($company->fresh()->twilio_number)->toBe('+32460000001');
});

test('an invalid number adds nothing', function () {
    Livewire::test(ListRappeloNumbers::class)
        ->callAction('addNumbers', data: ['numbers' => "+32460000001\nabc", 'can_send_sms' => true])
        ->assertHasFormErrors(['numbers']);

    expect(RappeloNumber::query()->count())->toBe(0);
});

test('chosen Twilio numbers are connected to Rappelo, then added', function () {
    config(['services.twilio.account_sid' => 'AC1', 'services.twilio.auth_token' => 'secret']);
    Http::fake([
        'api.twilio.com/2010-04-01/Accounts/AC1/IncomingPhoneNumbers.json*' => Http::response(['incoming_phone_numbers' => [
            ['sid' => 'PN1', 'phone_number' => '+32460000001', 'capabilities' => ['voice' => true, 'sms' => false]],
            ['sid' => 'PN2', 'phone_number' => '+32460000002', 'capabilities' => ['voice' => true, 'sms' => true]],
            ['sid' => 'PN3', 'phone_number' => '+32460000003', 'capabilities' => ['voice' => false, 'sms' => true]],
        ]]),
        'api.twilio.com/2010-04-01/Accounts/AC1/IncomingPhoneNumbers/PN1.json' => Http::response(['sid' => 'PN1']),
    ]);

    Livewire::test(ListRappeloNumbers::class)->callAction('importFromTwilio', data: ['sids' => ['PN1']])->assertHasNoFormErrors();

    $number = RappeloNumber::query()->sole();
    expect($number->number)->toBe('+32460000001')
        ->and($number->can_send_sms)->toBeFalse();
    Http::assertSent(fn ($request): bool => str_ends_with($request->url(), 'IncomingPhoneNumbers/PN1.json') && $request['VoiceUrl'] === route('webhooks.voice.shared'));
    Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'PN2'));
});

test('nothing is added when Twilio refuses the change', function () {
    config(['services.twilio.account_sid' => 'AC1', 'services.twilio.auth_token' => 'secret']);
    Http::fake([
        '*IncomingPhoneNumbers.json*' => Http::response(['incoming_phone_numbers' => [['sid' => 'PN1', 'phone_number' => '+32460000001', 'capabilities' => ['voice' => true, 'sms' => true]]]]),
        '*PN1.json' => Http::response([], 500),
    ]);

    Livewire::test(ListRappeloNumbers::class)->callAction('importFromTwilio', data: ['sids' => ['PN1']]);

    expect(RappeloNumber::query()->count())->toBe(0);
});

test('a number taken back leaves the artisan and rests', function () {
    $company = Company::factory()->create(['twilio_number' => '+32460000001']);
    $number = RappeloNumber::query()->sole();

    Livewire::test(ListRappeloNumbers::class)->callAction(TestAction::make('takeBack')->table($number));

    expect($company->fresh()->twilio_number)->toBeNull()
        ->and($number->fresh()->isResting())->toBeTrue();
});

test('an admin who spoke to the artisan confirms their phone', function () {
    RappeloNumber::factory()->create();
    $company = Company::factory()->newlyRegistered()->create();

    Livewire::test(ListCompanies::class)->callAction(TestAction::make('confirmPhone')->table($company));

    expect($company->fresh())
        ->hasVerifiedPhone()->toBeTrue()
        ->twilio_number->not->toBeNull();
});
