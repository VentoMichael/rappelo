<?php

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\SlotProposal;
use App\Notifications\AppointmentBooked;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\CustomerCancelled;
use App\Notifications\RescheduleRequested;
use Illuminate\Support\Facades\Notification;

test('an unknown token returns 404', function () {
    $this->get(route('tracking.show', 'unknown-token'))->assertNotFound();
});

test('the client picks a proposed slot and the appointment is confirmed', function () {
    Notification::fake();
    $lead = Lead::factory()->create(['status' => LeadStatus::SlotsProposed]);
    $slot = SlotProposal::factory()->for($lead)->create(['starts_at' => now()->addDays(2)->setTime(10, 0)]);

    $this->get(route('tracking.show', $lead->public_token))->assertSee($slot->label());

    $this->post(route('tracking.choose', $lead->public_token), ['slot' => $slot->id])
        ->assertRedirect(route('tracking.show', ['token' => $lead->public_token, 'info' => 'confirme']));

    $appointment = Appointment::query()->sole();
    expect($lead->fresh()->status)->toBe(LeadStatus::Confirmed)
        ->and($appointment->starts_at->equalTo($slot->starts_at))->toBeTrue()
        ->and($slot->fresh()->chosen_at)->not->toBeNull();

    Notification::assertSentTo($lead->customer, AppointmentConfirmed::class);
    Notification::assertSentTo($lead->company, AppointmentBooked::class);
});

test('a slot cannot be chosen twice', function () {
    Notification::fake();
    $lead = Lead::factory()->create(['status' => LeadStatus::SlotsProposed]);
    $slots = SlotProposal::factory()->for($lead)->count(2)->create();

    $this->post(route('tracking.choose', $lead->public_token), ['slot' => $slots[0]->id])->assertRedirect();

    $this->post(route('tracking.choose', $lead->public_token), ['slot' => $slots[1]->id])
        ->assertStatus(422)
        ->assertSee('déjà été choisi', false);

    expect(Appointment::query()->count())->toBe(1);
});

test('a slot from another request is rejected', function () {
    Notification::fake();
    $lead = Lead::factory()->create(['status' => LeadStatus::SlotsProposed]);
    $foreignSlot = SlotProposal::factory()->create();

    $this->post(route('tracking.choose', $lead->public_token), ['slot' => $foreignSlot->id])->assertStatus(422);

    expect(Appointment::query()->count())->toBe(0);
});

test('the client asks to move the appointment and the artisan is told', function () {
    Notification::fake();
    $appointment = Appointment::factory()->create();
    $lead = $appointment->lead;

    $this->post(route('tracking.reschedule', $lead->public_token))->assertRedirect();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled)
        ->and($lead->fresh()->status)->toBe(LeadStatus::New);
    Notification::assertSentTo($lead->company, RescheduleRequested::class);
});

test('the client confirms they will be present', function () {
    $appointment = Appointment::factory()->create(['customer_confirmed_at' => null]);

    $this->post(route('tracking.confirm', $appointment->lead->public_token))->assertRedirect();

    expect($appointment->fresh()->customer_confirmed_at)->not->toBeNull();
});

test('a time taken by another client is crossed out and cannot be chosen any more', function () {
    Notification::fake();
    $company = Company::factory()->create();
    [$first, $second] = Lead::factory()->for($company)->count(2)->create(['status' => LeadStatus::SlotsProposed]);
    $sameTime = now()->addDays(2)->setTime(10, 0);
    $firstSlot = SlotProposal::factory()->for($first)->create(['starts_at' => $sameTime]);
    $takenSlot = SlotProposal::factory()->for($second)->create(['starts_at' => $sameTime]);
    $freeSlot = SlotProposal::factory()->for($second)->create(['starts_at' => $sameTime->addDay(), 'ends_at' => $sameTime->addDay()->addHour()]);

    $this->post(route('tracking.choose', $first->public_token), ['slot' => $firstSlot->id])->assertRedirect();

    $this->get(route('tracking.show', $second->public_token))
        ->assertSee('Déjà pris')
        ->assertDontSee('value="'.$takenSlot->id.'"', false)
        ->assertSee('value="'.$freeSlot->id.'"', false);
    $this->post(route('tracking.choose', $second->public_token), ['slot' => $takenSlot->id])
        ->assertUnprocessable()
        ->assertSee('Ce créneau vient d\'être pris par un autre client.');
    expect(Appointment::query()->count())->toBe(1);

    $this->post(route('tracking.choose', $second->public_token), ['slot' => $freeSlot->id])->assertRedirect();
    expect(Appointment::query()->count())->toBe(2);
});

test('only an appointment that really overlaps takes the time', function (array $existing, bool $isTaken) {
    $lead = Lead::factory()->create(['status' => LeadStatus::SlotsProposed]);
    $slot = SlotProposal::factory()->for($lead)->create();
    $other = ($existing['same_company'] ?? true) ? Lead::factory()->for($lead->company)->create() : Lead::factory()->create();
    Appointment::factory()->for($other)->create([
        'starts_at' => $slot->starts_at->addMinutes($existing['offset']),
        'ends_at' => $slot->starts_at->addMinutes($existing['offset'] + 60),
        'status' => $existing['status'] ?? AppointmentStatus::Confirmed,
    ]);

    expect($lead->isSlotTaken($slot))->toBe($isTaken);
})->with([
    'half an hour later' => [['offset' => 30], true],
    'right after' => [['offset' => 60], false],
    'right before' => [['offset' => -60], false],
    'cancelled since' => [['offset' => 0, 'status' => AppointmentStatus::Cancelled], false],
    'another artisan' => [['offset' => 0, 'same_company' => false], false],
]);

test('a client with no time left asks for others and the artisan is told', function () {
    Notification::fake();
    $lead = Lead::factory()->create(['status' => LeadStatus::SlotsProposed]);
    $slot = SlotProposal::factory()->for($lead)->create();
    $this->post(route('tracking.reschedule', $lead->public_token));
    expect($lead->fresh()->status)->toBe(LeadStatus::SlotsProposed);

    Appointment::factory()->for(Lead::factory()->for($lead->company))->create(['starts_at' => $slot->starts_at, 'ends_at' => $slot->ends_at]);

    $this->get(route('tracking.show', $lead->public_token))->assertSee('Demander d\'autres créneaux');
    $this->post(route('tracking.reschedule', $lead->public_token))->assertRedirect();

    expect($lead->fresh()->status)->toBe(LeadStatus::New);
    Notification::assertSentTo($lead->company, fn (RescheduleRequested $notification): bool => $notification->isOutOfSlots);
});

test('tapping twice on the same time shows the confirmation, not an error', function () {
    Notification::fake();
    $lead = Lead::factory()->create(['status' => LeadStatus::SlotsProposed]);
    $slot = SlotProposal::factory()->for($lead)->create();

    foreach (range(1, 2) as $tap) {
        $this->post(route('tracking.choose', $lead->public_token), ['slot' => $slot->id])
            ->assertRedirect(route('tracking.show', ['token' => $lead->public_token, 'info' => 'confirme']));
    }

    expect(Appointment::query()->count())->toBe(1);
});

test('the client confirms their presence after the reminder, not when choosing the time', function () {
    Notification::fake();
    $lead = Lead::factory()->create(['status' => LeadStatus::SlotsProposed]);
    $slot = SlotProposal::factory()->for($lead)->create();
    $this->post(route('tracking.choose', $lead->public_token), ['slot' => $slot->id]);
    $this->get(route('tracking.show', $lead->public_token))->assertDontSee('Je serai présent');

    Appointment::query()->sole()->update(['reminder_sent_at' => now()]);

    $this->get(route('tracking.show', $lead->public_token))->assertSee('Je serai présent');
});

test('a past appointment cannot be moved', function () {
    Notification::fake();
    $appointment = Appointment::factory()->create(['starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour()]);

    $this->get(route('tracking.show', $appointment->lead->public_token))->assertDontSee('Je dois déplacer');
    $this->post(route('tracking.reschedule', $appointment->lead->public_token))->assertRedirect();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Confirmed);
    Notification::assertNothingSent();
});

test('nothing is booked while the artisan\'s service is paused, since nobody would be told', function () {
    $lead = Lead::factory()->for(Company::factory()->suspended())->create(['status' => LeadStatus::SlotsProposed]);
    $slot = SlotProposal::factory()->for($lead)->create();

    $this->post(route('tracking.choose', $lead->public_token), ['slot' => $slot->id])
        ->assertUnprocessable()
        ->assertSee('Ce service est en pause');

    expect(Appointment::query()->count())->toBe(0);
});

test('the client cancels the appointment: the time is free again and the artisan is told', function () {
    Notification::fake();
    $appointment = Appointment::factory()->create();
    $lead = $appointment->lead;

    $this->post(route('tracking.cancel', $lead->public_token))
        ->assertRedirect(route('tracking.show', ['token' => $lead->public_token, 'info' => 'annulation']));

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled)
        ->and($lead->fresh()->status)->toBe(LeadStatus::Cancelled)
        ->and($lead->company->isBooked($appointment->starts_at, $appointment->ends_at, except: Lead::factory()->for($lead->company)->create()))->toBeFalse();
    Notification::assertSentTo($lead->company, CustomerCancelled::class);
    $this->get(route('tracking.show', $lead->public_token))->assertOk()->assertSee('Demande annulée')->assertDontSee('Annuler le rendez-vous');
});

test('cancelling twice tells the artisan only once', function () {
    Notification::fake();
    $lead = Appointment::factory()->create()->lead;

    foreach (range(1, 2) as $tap) {
        $this->post(route('tracking.cancel', $lead->public_token))->assertRedirect();
    }

    Notification::assertSentToTimes($lead->company, CustomerCancelled::class, 1);
});

test('a past appointment can be neither cancelled nor added to the calendar', function () {
    Notification::fake();
    $appointment = Appointment::factory()->create(['starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour()]);

    $this->post(route('tracking.cancel', $appointment->lead->public_token))->assertRedirect();
    $this->get(route('tracking.calendar', $appointment->lead->public_token))->assertNotFound();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Confirmed);
    Notification::assertNothingSent();
});

test('the client adds the appointment to their calendar', function () {
    $this->travelTo('2026-07-01 12:00:00');
    $company = Company::factory()->create(['name' => 'Dupont, Fils; Plomberie et chauffage de la région liégeoise']);
    $customer = Customer::factory()->for($company)->create(['address' => 'Rue de la Station 12, Seraing', 'postcode' => '4100']);
    $lead = Lead::factory()->for($company)->for($customer)->create(['status' => LeadStatus::Confirmed]);
    Appointment::factory()->for($lead)->create(['starts_at' => '2026-07-03 10:00:00', 'ends_at' => '2026-07-03 11:30:00']);

    $response = $this->get(route('tracking.calendar', $lead->public_token))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');

    $lines = explode("\r\n", $response->getContent());
    $unfolded = str_replace("\r\n ", '', $response->getContent());

    expect(max(array_map(strlen(...), $lines)))->toBeLessThanOrEqual(75)
        ->and($unfolded)
        ->toContain("DTSTART:20260703T080000Z\r\nDTEND:20260703T093000Z")
        ->toContain('SUMMARY:Dupont\\, Fils\\; Plomberie et chauffage de la région liégeoise')
        ->toContain('LOCATION:Rue de la Station 12\\, Seraing\\, 4100')
        ->toContain($lead->trackingUrl());
});
