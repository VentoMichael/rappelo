<?php

use App\Enums\MessageStatus;
use App\Models\Call;
use App\Models\Company;
use App\Models\MessageLog;
use App\Models\RappeloNumber;
use App\Models\User;
use App\Notifications\PhoneCode;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->newlyRegistered()->create(['phone' => '+32470123456']);
    $this->actingAs(User::factory()->for($this->company)->create());
});

function lastCode(): string
{
    preg_match('/\d{6}/', MessageLog::query()->where('template', PhoneCode::TEMPLATE)->latest('id')->firstOrFail()->body, $match);

    return $match[0];
}

function wrongCode(): string
{
    return lastCode() === '000000' ? '000001' : '000000';
}

test('an artisan confirms their phone with the code and receives a Rappelo number', function () {
    $number = RappeloNumber::factory()->create();

    $page = Livewire::test('pages::app.start')->call('sendCode')->assertHasNoErrors();
    $sms = MessageLog::query()->sole();
    expect($sms->recipient)->toBe('+32470123456')
        ->and($sms->status)->toBe(MessageStatus::Sent);

    $page->set('code', lastCode())->call('confirmCode')
        ->assertHasNoErrors()
        ->assertSee("**61*{$number->number}#");

    expect($this->company->fresh())
        ->verified_phone->toBe('+32470123456')
        ->twilio_number->toBe($number->number)
        ->canSendMessages()->toBeTrue();
    expect(MessageLog::query()->where('template', 'billing_number_activated')->sole()->body)->toContain("**61*{$number->number}#");
});

test('an artisan installed by an admin accepts the terms once', function () {
    $this->company->update(['terms_accepted_at' => null]);

    Livewire::test('pages::app.start')
        ->assertSee('Acceptez les conditions')
        ->call('acceptTerms')
        ->assertDontSee('Acceptez les conditions');

    $acceptedAt = $this->company->fresh()->terms_accepted_at;
    expect($acceptedAt)->not->toBeNull();

    $this->travel(1)->days();
    $this->company->fresh()->acceptTerms();
    expect($this->company->fresh()->terms_accepted_at->equalTo($acceptedAt))->toBeTrue();
});

test('a wrong code confirms nothing', function () {
    Livewire::test('pages::app.start')->call('sendCode')
        ->set('code', wrongCode())->call('confirmCode')
        ->assertHasErrors('code');

    expect($this->company->fresh()->verified_phone)->toBeNull();
});

test('the code stops working after five wrong guesses', function () {
    $page = Livewire::test('pages::app.start')->call('sendCode');
    $code = lastCode();

    foreach (range(1, 5) as $ignored) {
        $page->set('code', wrongCode())->call('confirmCode');
    }

    $page->set('code', $code)->call('confirmCode')->assertHasErrors('code');
    expect($this->company->fresh()->verified_phone)->toBeNull();
});

test('the code stops working after ten minutes', function () {
    $page = Livewire::test('pages::app.start')->call('sendCode');
    $code = lastCode();
    $this->travel(11)->minutes();

    $page->set('code', $code)->call('confirmCode')->assertHasErrors('code');
    expect($this->company->fresh()->verified_phone)->toBeNull();
});

test('a code sent to one phone does not confirm another', function () {
    $page = Livewire::test('pages::app.start')->call('sendCode');
    $code = lastCode();
    $this->company->update(['phone' => '+32479999999']);
    $this->actingAs(User::query()->sole());

    Livewire::test('pages::app.start')->set('code', $code)->call('confirmCode')->assertHasErrors('code');
    expect($this->company->fresh()->verified_phone)->toBeNull();
});

test('a mistyped phone is corrected before the code leaves', function () {
    Livewire::test('pages::app.start')->set('phone', '0479 11 22 33')->call('sendCode')->assertHasNoErrors();

    expect($this->company->fresh()->phone)->toBe('+32479112233')
        ->and(MessageLog::query()->sole()->recipient)->toBe('+32479112233');
});

test('codes cannot be requested without end', function () {
    $page = Livewire::test('pages::app.start');

    foreach (range(1, 5) as $ignored) {
        $page->call('sendCode');
    }

    $page->assertHasErrors('phone');
    expect(MessageLog::query()->count())->toBe(4);
});

test('one phone cannot be flooded from several accounts', function () {
    foreach (Company::factory()->newlyRegistered()->count(7)->create(['phone' => '+32470123456']) as $company) {
        $this->actingAs(User::factory()->for($company)->create());
        Livewire::test('pages::app.start')->call('sendCode');
    }

    expect(MessageLog::query()->withoutGlobalScopes()->count())->toBe(6);
});

test('without a free number the artisan is told to wait', function () {
    $this->company->update(['verified_phone' => $this->company->phone]);

    $this->get(route('app.start'))->assertOk()->assertSee('Votre numéro est en préparation');
});

test('the code is shown on screen only while SMS are simulated outside production', function () {
    $page = Livewire::test('pages::app.start')->call('sendCode')->assertSee(lastCode());

    $this->app->detectEnvironment(fn (): string => 'production');

    $page->call('$refresh')->assertDontSee(lastCode());
});

test('a real forwarded call completes the last step, a simulated one does not', function (string $callSid, bool $isDone) {
    $this->company->update(['verified_phone' => $this->company->phone, 'twilio_number' => '+32460000001']);
    Call::factory()->for($this->company)->create(['provider_call_sid' => $callSid]);

    expect($this->company->hasReceivedRealCall())->toBe($isDone);
})->with([
    'real call' => ['CA123', true],
    'simulated call' => [Call::TEST_PREFIX.'123', false],
]);

test('finishing hides the setup steps', function () {
    Livewire::test('pages::app.start')->call('finish')->assertRedirect(route('app.leads'));

    expect($this->company->fresh()->setup_completed_at)->not->toBeNull();
    $this->get(route('dashboard'))->assertRedirect(route('app.leads'));
});

test('other pages ask to confirm the phone until it is done', function () {
    $this->get(route('app.leads'))->assertSee('Confirmez votre GSM pour activer les SMS');

    $this->company->update(['verified_phone' => $this->company->phone]);

    $this->actingAs(User::query()->sole())->get(route('app.leads'))->assertDontSee('Confirmez votre GSM');
});
