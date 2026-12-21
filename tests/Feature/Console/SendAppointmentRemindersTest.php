<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Support\Facades\Notification;

test('clients are reminded the day before their appointment, once', function () {
    Notification::fake();
    $this->freezeTime();
    $appointment = Appointment::factory()->create([
        'starts_at' => now()->addHours(20),
        'ends_at' => now()->addHours(21),
        'created_at' => now()->subDays(3),
    ]);

    $this->artisan('appointments:send-reminders')->assertSuccessful();
    $this->artisan('appointments:send-reminders')->assertSuccessful();

    Notification::assertSentToTimes($appointment->lead->customer, AppointmentReminder::class, 1);
    expect($appointment->fresh()->reminder_sent_at)->not->toBeNull();
});

test('no reminder is sent for an appointment booked less than a day ahead', function () {
    Notification::fake();
    $this->freezeTime();
    Appointment::factory()->create([
        'starts_at' => now()->addHours(20),
        'ends_at' => now()->addHours(21),
        'created_at' => now()->subHour(),
    ]);

    $this->artisan('appointments:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});

test('cancelled and distant appointments are not reminded', function () {
    Notification::fake();
    $this->freezeTime();
    Appointment::factory()->create(['status' => AppointmentStatus::Cancelled, 'starts_at' => now()->addHours(20), 'created_at' => now()->subDays(3)]);
    Appointment::factory()->create(['starts_at' => now()->addDays(3), 'created_at' => now()->subDays(3)]);

    $this->artisan('appointments:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});
