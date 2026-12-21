<?php

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\SlotProposal;
use App\Notifications\AppointmentBooked;
use App\Notifications\AppointmentConfirmed;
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
