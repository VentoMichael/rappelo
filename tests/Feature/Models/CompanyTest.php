<?php

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Lead;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->company = Company::factory()->create();
    foreach ([1, 2, 3, 4, 5] as $weekday) {
        $this->company->availabilityRules()->create(['weekday' => $weekday, 'start_time' => '08:00', 'end_time' => '17:00']);
    }
});

test('the response promise follows the opening hours', function (string $now, string $expected) {
    expect($this->company->responsePromise(CarbonImmutable::parse($now)))->toBe($expected);
})->with([
    'during opening hours' => ['2026-12-21 10:00', 'Je vous réponds dès que possible aujourd\'hui.'],
    'monday evening' => ['2026-12-21 20:00', 'Je vous réponds demain à partir de 8h00.'],
    'early morning' => ['2026-12-21 06:30', 'Je vous réponds aujourd\'hui à partir de 8h00.'],
    'friday evening' => ['2026-12-25 19:00', 'Je vous réponds lundi à partir de 8h00.'],
]);

test('there is no time promise without opening hours', function () {
    $this->company->availabilityRules()->delete();

    expect($this->company->fresh()->responsePromise())->toBe('Je vous réponds dès que possible.');
});

test('suggested slots stay within opening hours and skip booked times', function () {
    $from = CarbonImmutable::parse('2026-12-21 07:00');
    $lead = Lead::factory()->for($this->company)->create();
    Appointment::factory()->create([
        'company_id' => $this->company->id,
        'lead_id' => $lead->id,
        'starts_at' => '2026-12-21 08:00',
        'ends_at' => '2026-12-21 09:00',
    ]);

    $slots = array_map(fn (CarbonImmutable $slot) => $slot->format('D H:i'), $this->company->suggestedSlots(60, 4, $from));

    expect($slots)->toBe(['Mon 10:00', 'Mon 12:00', 'Mon 14:00', 'Mon 16:00']);
});

test('the default missed call SMS names the artisan and links the form', function () {
    $company = Company::factory()->make(['name' => 'Plomberie Dupont', 'missed_call_sms' => null]);

    expect($company->missedCallSms('https://rappelo.test/d/x'))
        ->toStartWith('Bonjour, ici Plomberie Dupont.')
        ->toContain('https://rappelo.test/d/x')
        ->toEndWith('En cas de danger immédiat : 112.');
});
