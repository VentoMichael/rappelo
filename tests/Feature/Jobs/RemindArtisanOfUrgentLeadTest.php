<?php

use App\Jobs\RemindArtisanOfUrgentLead;
use App\Models\Lead;
use App\Notifications\ArtisanNewLead;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

test('an unread urgent request is repeated, then the reminders stop', function () {
    Notification::fake();
    Queue::fake([RemindArtisanOfUrgentLead::class]);
    config(['rappelo.urgent_reminder_attempts' => 2]);
    $lead = Lead::factory()->urgent()->create();

    (new RemindArtisanOfUrgentLead($lead, attempt: 1))->handle();
    (new RemindArtisanOfUrgentLead($lead, attempt: 2))->handle();

    Notification::assertSentToTimes($lead->company, ArtisanNewLead::class, 2);
    Notification::assertSentTo($lead->company, fn (ArtisanNewLead $notification): bool => $notification->isReminder);
    Queue::assertPushedTimes(RemindArtisanOfUrgentLead::class, 1);
});

test('an urgent request the artisan has opened is not repeated', function () {
    Notification::fake();
    $lead = Lead::factory()->urgent()->create(['opened_at' => now()]);

    (new RemindArtisanOfUrgentLead($lead, attempt: 1))->handle();

    Notification::assertNothingSent();
});
