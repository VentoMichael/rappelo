<?php

use App\Enums\AppointmentStatus;
use App\Enums\CallStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\ServiceType;
use App\Models\SlotProposal;
use App\Models\User;
use App\Notifications\AppointmentBooked;
use App\Notifications\AppointmentConfirmed;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->company = Company::factory()->create();
    $this->actingAs(User::factory()->forCompany($this->company)->create());
    $this->time = CarbonImmutable::now()->addDays(3)->setTime(10, 0);
});

test('the artisan sets the appointment agreed by phone and only the client is told', function () {
    $lead = Lead::factory()->for($this->company)->create(['status' => LeadStatus::SlotsProposed]);
    SlotProposal::factory()->for($lead)->create();

    Livewire::test('pages::app.lead', ['lead' => $lead])
        ->set('startsAt', $this->time->format('Y-m-d\TH:i'))
        ->call('bookAppointment')
        ->assertHasNoErrors()
        ->assertSee('Rendez-vous fixé par vous')
        ->assertDontSee('Le client a choisi');

    expect($lead->fresh()->status)->toBe(LeadStatus::Confirmed)
        ->and($lead->fresh()->appointment->starts_at->equalTo($this->time))->toBeTrue()
        ->and($lead->slotProposals()->count())->toBe(0);
    Notification::assertSentTo($lead->customer, AppointmentConfirmed::class, fn (AppointmentConfirmed $notification): bool => ! $notification->isMoved);
    Notification::assertNotSentTo($this->company, AppointmentBooked::class);
});

test('moving an appointment frees the old time and tells the client it moved', function () {
    $lead = Lead::factory()->for($this->company)->create(['status' => LeadStatus::Confirmed]);
    $oldAppointment = Appointment::factory()->for($lead)->create();

    Livewire::test('pages::app.lead', ['lead' => $lead])
        ->set('startsAt', $this->time->format('Y-m-d\TH:i'))
        ->call('bookAppointment')
        ->assertHasNoErrors();

    expect($oldAppointment->fresh()->status)->toBe(AppointmentStatus::Cancelled)
        ->and($lead->fresh()->appointment->starts_at->equalTo($this->time))->toBeTrue();
    Notification::assertSentTo(
        $lead->customer,
        AppointmentConfirmed::class,
        fn (AppointmentConfirmed $notification): bool => str_contains($notification->toSms($lead->customer)->body, 'rendez-vous déplacé au'),
    );
});

test('the time must be in the future', function () {
    $lead = Lead::factory()->for($this->company)->create();

    Livewire::test('pages::app.lead', ['lead' => $lead])
        ->set('startsAt', now()->subHour()->format('Y-m-d\TH:i'))
        ->call('bookAppointment')
        ->assertHasErrors('startsAt');

    expect($lead->fresh()->appointment)->toBeNull();
});

test('a time already booked is refused and nothing is saved', function () {
    $otherLead = Lead::factory()->for($this->company)->create(['status' => LeadStatus::Confirmed]);
    Appointment::factory()->for($otherLead)->create(['starts_at' => $this->time, 'ends_at' => $this->time->addHour()]);
    $lead = Lead::factory()->for($this->company)->create();
    $busyTime = $this->time->addMinutes(30)->format('Y-m-d\TH:i');

    Livewire::test('pages::app.lead', ['lead' => $lead])
        ->set('startsAt', $busyTime)
        ->call('bookAppointment')
        ->assertHasErrors('startsAt');
    Livewire::test('pages::app.appointment-create')
        ->set('name', 'Client Refusé')
        ->set('phone', '0470 11 22 33')
        ->set('startsAt', $busyTime)
        ->call('save')
        ->assertHasErrors('startsAt')
        ->assertNoRedirect();

    expect($lead->fresh()->status)->toBe(LeadStatus::New)
        ->and(Customer::query()->where('name', 'Client Refusé')->exists())->toBeFalse()
        ->and(Appointment::query()->count())->toBe(1);
    Notification::assertNothingSent();
});

test('an appointment is added for someone who never filled in the form', function () {
    $serviceType = ServiceType::factory()->for($this->company)->create(['duration_minutes' => 90, 'active' => true]);

    Livewire::test('pages::app.appointment-create')
        ->set('serviceTypeId', $serviceType->id)
        ->set('name', 'Lucie Martin')
        ->set('phone', '0470 11 22 33')
        ->set('startsAt', $this->time->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('app.agenda'));

    $lead = Lead::query()->sole();
    expect($lead->source)->toBe(LeadSource::Phone)
        ->and($lead->status)->toBe(LeadStatus::Confirmed)
        ->and($lead->consent_at)->toBeNull()
        ->and($lead->customer->phone)->toBe('+32470112233')
        ->and($lead->appointment->ends_at->equalTo($this->time->addMinutes(90)))->toBeTrue();
    Notification::assertSentTo($lead->customer, AppointmentConfirmed::class);
    $this->get(route('app.agenda'))->assertSee('Lucie Martin');
    $this->get(route('app.leads.show', $lead))->assertOk()->assertSee('Aucune description.');
    $this->get($lead->trackingUrl())->assertOk()->assertSee('Rendez-vous confirmé');
});

test('the type of work can be cleared, and a way to reach the client is required', function () {
    $serviceType = ServiceType::factory()->for($this->company)->create(['active' => true]);

    Livewire::test('pages::app.appointment-create')
        ->set('serviceTypeId', $serviceType->id)
        ->set('serviceTypeId', '')
        ->set('name', 'Lucie Martin')
        ->set('startsAt', $this->time->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors('serviceTypeId')
        ->assertHasErrors('phone');
});

test('a missed call becomes an appointment and leaves the call list', function () {
    $calls = Call::factory()->for($this->company)->count(2)->create(['from_number' => '+32470112233']);
    $otherCall = Call::factory()->for($this->company)->create(['from_number' => '+32470445566']);

    Livewire::withQueryParams(['appel' => $calls->first()->id])
        ->test('pages::app.appointment-create')
        ->assertSet('phone', '0470 11 22 33')
        ->set('name', 'Lucie Martin')
        ->set('startsAt', $this->time->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors();

    $lead = Lead::query()->sole();
    expect($lead->call_id)->toBe($calls->first()->id)
        ->and($calls->map->fresh()->pluck('lead_id')->unique()->all())->toBe([$lead->id])
        ->and($calls->first()->fresh()->status)->toBe(CallStatus::Converted)
        ->and($otherCall->fresh()->lead_id)->toBeNull();
});

test('a known client is filled in and keeps one history', function () {
    $customer = Customer::factory()->for($this->company)->create(['phone' => '+32470112233', 'locale' => 'nl']);

    Livewire::withQueryParams(['client' => $customer->id])
        ->test('pages::app.appointment-create')
        ->assertSet('name', $customer->name)
        ->set('startsAt', $this->time->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors();

    expect(Lead::query()->sole()->customer_id)->toBe($customer->id)
        ->and($customer->fresh()->locale)->toBe('nl');
});

test('another artisan\'s call or client cannot be used', function () {
    $call = Call::factory()->create();
    $customer = Customer::factory()->create();

    $this->get(route('app.agenda.create', ['appel' => $call->id]))->assertNotFound();
    $this->get(route('app.agenda.create', ['client' => $customer->id]))->assertNotFound();
});

test('the confirmation only promises a reminder that will leave', function () {
    $lead = Lead::factory()->for($this->company)->create();
    $today = Appointment::factory()->for($lead)->create(['starts_at' => now()->addHours(5), 'ends_at' => now()->addHours(6)]);
    $nextWeek = Appointment::factory()->for($lead)->create(['starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHour()]);

    expect((new AppointmentConfirmed($today))->toSms($lead->customer)->body)->not->toContain('rappel')
        ->and((new AppointmentConfirmed($nextWeek))->toSms($lead->customer)->body)->toContain('rappel la veille');
});

test('a public link cannot pretend to be an appointment added by the artisan', function () {
    expect(LeadSource::fromLink('telephone'))->toBe(LeadSource::Direct);
});
