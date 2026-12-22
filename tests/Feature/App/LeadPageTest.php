<?php

use App\Actions\Leads\ChooseSlot;
use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadPhoto;
use App\Models\SlotProposal;
use App\Models\User;
use App\Notifications\AppointmentReminder;
use App\Notifications\LeadDeclined;
use App\Notifications\SlotsProposed;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->user = User::factory()->forCompany($this->company)->create();
    $this->lead = Lead::factory()->for($this->company)->create();
});

test('opening a request marks it as read', function () {
    $this->actingAs($this->user)
        ->get(route('app.leads.show', $this->lead))
        ->assertOk()
        ->assertSee($this->lead->customer->name);

    expect($this->lead->fresh()->opened_at)->not->toBeNull();
});

test('another artisan\'s request returns 404', function () {
    $otherLead = Lead::factory()->create();

    $this->actingAs($this->user)->get(route('app.leads.show', $otherLead))->assertNotFound();
});

test('the request list only shows the artisan\'s own requests', function () {
    $ownCustomerName = $this->lead->customer->name;
    $otherCustomerName = Lead::factory()->create()->customer->name;

    $this->actingAs($this->user)
        ->get(route('app.leads'))
        ->assertOk()
        ->assertSee($ownCustomerName)
        ->assertDontSee($otherCustomerName);
});

test('the artisan proposes slots and the client is notified', function () {
    Notification::fake();
    $this->freezeTime();
    $this->actingAs($this->user);

    Livewire::test('pages::app.lead', ['lead' => $this->lead])
        ->set('proposedTimes.0', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('proposedTimes.1', now()->addDays(3)->format('Y-m-d\TH:i'))
        ->call('proposeSlots')
        ->assertHasNoErrors();

    expect($this->lead->fresh()->status)->toBe(LeadStatus::SlotsProposed)
        ->and($this->lead->slotProposals()->count())->toBe(2);
    Notification::assertSentTo($this->lead->customer, SlotsProposed::class);
});

test('slots in the past are refused', function () {
    Notification::fake();
    $this->actingAs($this->user);

    Livewire::test('pages::app.lead', ['lead' => $this->lead])
        ->set('proposedTimes.0', now()->subDay()->format('Y-m-d\TH:i'))
        ->call('proposeSlots')
        ->assertHasErrors(['proposedTimes.0']);

    Notification::assertNothingSent();
});

test('the artisan cannot propose a time when they already have an appointment', function () {
    Notification::fake();
    $appointment = Appointment::factory()->for(Lead::factory()->for($this->company))->create();
    $this->actingAs($this->user);

    Livewire::test('pages::app.lead', ['lead' => $this->lead])
        ->set('proposedTimes.0', $appointment->starts_at->format('Y-m-d\TH:i'))
        ->call('proposeSlots')
        ->assertHasErrors(['proposedTimes.0']);

    Notification::assertNothingSent();
});

test('proposing new slots on a confirmed request cancels the current appointment', function () {
    Notification::fake();
    $appointment = Appointment::factory()->create(['company_id' => $this->company->id, 'lead_id' => $this->lead->id]);
    $this->lead->update(['status' => LeadStatus::Confirmed]);
    $this->actingAs($this->user);

    Livewire::test('pages::app.lead', ['lead' => $this->lead])
        ->set('proposedTimes.0', now()->addDays(4)->format('Y-m-d\TH:i'))
        ->call('proposeSlots')
        ->assertHasNoErrors();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);
});

test('the artisan declines with a polite message sent to the client', function () {
    Notification::fake();
    $this->actingAs($this->user);

    Livewire::test('pages::app.lead', ['lead' => $this->lead])
        ->set('declineMessage', 'Désolé, je suis complet ce mois-ci.')
        ->call('decline')
        ->assertHasNoErrors();

    expect($this->lead->fresh())
        ->status->toBe(LeadStatus::Declined)
        ->decline_message->toBe('Désolé, je suis complet ce mois-ci.');
    Notification::assertSentTo($this->lead->customer, LeadDeclined::class);
});

test('the artisan promises to call back', function () {
    $this->actingAs($this->user);

    Livewire::test('pages::app.lead', ['lead' => $this->lead])->call('promiseCallback');

    expect($this->lead->fresh()->status)->toBe(LeadStatus::CallingBack);
});

test('a closed request cannot be answered again', function () {
    $this->lead->update(['status' => LeadStatus::Declined]);
    $this->actingAs($this->user);

    Livewire::test('pages::app.lead', ['lead' => $this->lead])
        ->call('promiseCallback')
        ->assertForbidden();
});

test('photos are only served to the artisan who received them', function () {
    Storage::fake('local');
    Storage::disk('local')->put('leads/photo.jpg', 'image');
    $photo = LeadPhoto::factory()->for($this->lead)->create(['path' => 'leads/photo.jpg']);

    $this->get(route('app.photos.show', $photo))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->forCompany()->create())->get(route('app.photos.show', $photo))->assertNotFound();
    $this->actingAs($this->user)->get(route('app.photos.show', $photo))->assertOk();
});

test('the history reads from bottom to top, the latest event first', function () {
    $this->lead->forceFill(['created_at' => now()->subDay(), 'opened_at' => now()->subHours(3), 'callback_promised_at' => now()->subHour()])->save();

    $this->actingAs($this->user)
        ->get(route('app.leads.show', $this->lead))
        ->assertSeeInOrder(['Historique', 'Vous avez promis de rappeler', 'Ouverte par vous', 'Demande reçue']);
});

test('declining a confirmed request frees the time and stops the reminder', function () {
    Notification::fake();
    $this->freezeTime();
    $this->lead->update(['status' => LeadStatus::Confirmed]);
    $appointment = Appointment::factory()->for($this->lead)->create(['starts_at' => now()->addHours(20), 'ends_at' => now()->addHours(21), 'created_at' => now()->subDays(3)]);
    $this->actingAs($this->user);

    Livewire::test('pages::app.lead', ['lead' => $this->lead])->call('decline')->assertHasNoErrors();
    $this->artisan('appointments:send-reminders');

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);
    Notification::assertNotSentTo($this->lead->customer, AppointmentReminder::class);
});

test('an artisan does not undo by mistake what the client just chose', function () {
    Notification::fake();
    $this->lead->update(['status' => LeadStatus::SlotsProposed]);
    $slot = SlotProposal::factory()->for($this->lead)->create();
    $page = Livewire::actingAs($this->user)->test('pages::app.lead', ['lead' => $this->lead]);
    app(ChooseSlot::class)->handle($this->lead, $slot->id);

    $page->call('decline')->assertDispatched('toast-show');
    expect($this->lead->fresh()->status)->toBe(LeadStatus::Confirmed);

    $page->call('decline');
    expect($this->lead->fresh()->status)->toBe(LeadStatus::Declined);
});

test('the artisan is told to call a client Rappelo cannot write to', function () {
    Notification::fake();
    $this->lead->customer->update(['phone' => '+3242345678', 'email' => null]);

    Livewire::actingAs($this->user)->test('pages::app.lead', ['lead' => $this->lead])
        ->assertSee('Rappelo ne peut pas écrire à ce client')
        ->set('proposedTimes.0', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->call('proposeSlots')
        ->assertDispatched('toast-show', fn (string $event, array $params): bool => $params['dataset']['variant'] === 'warning');
});

test('Rappelo staff looking at a request do not mark it as read', function () {
    $this->actingAs($this->user)->withSession(['impersonator_id' => 1])->get(route('app.leads.show', $this->lead))->assertOk();

    expect($this->lead->fresh()->opened_at)->toBeNull();
});

test('older requests stay within reach', function () {
    Lead::factory()->for($this->company)->for($this->lead->customer)->count(50)->create(['created_at' => now()->addMinute()]);
    $this->lead->update(['description' => 'La plus ancienne demande']);

    Livewire::actingAs($this->user)->test('pages::app.leads')
        ->assertDontSee('La plus ancienne demande')
        ->call('showMore')
        ->assertSee('La plus ancienne demande');
});
