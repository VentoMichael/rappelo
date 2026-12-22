<?php

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\AppointmentCancelled;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('cancelling an appointment tells the client and puts the request back on the to-do list', function () {
    Notification::fake();
    $user = User::factory()->forCompany()->create();
    $lead = Lead::factory()->for($user->company)->create(['status' => LeadStatus::Confirmed]);
    $appointment = Appointment::factory()->for($lead)->create();

    Livewire::actingAs($user)->test('pages::app.agenda')
        ->assertSee($lead->customer->name)
        ->call('cancel', $appointment->id)
        ->assertDontSee($lead->customer->name);

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled)
        ->and($lead->fresh()->status)->toBe(LeadStatus::New);
    Notification::assertSentTo($lead->customer, AppointmentCancelled::class);
});

test('an artisan cannot cancel another artisan\'s appointment', function () {
    Notification::fake();
    $appointment = Appointment::factory()->create();

    Livewire::actingAs(User::factory()->forCompany()->create())
        ->test('pages::app.agenda')
        ->call('cancel', $appointment->id)
        ->assertNotFound();

    expect(Appointment::query()->withoutGlobalScopes()->find($appointment->id)->status)->toBe(AppointmentStatus::Confirmed);
    Notification::assertNothingSent();
});
