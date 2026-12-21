<?php

use App\Actions\Leads\CancelAppointment;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Agenda')] class extends Component {
    /**
     * Upcoming appointments grouped by day.
     *
     * @return Collection<string, Collection<int, Appointment>>
     */
    #[Computed]
    public function days(): Collection
    {
        return Appointment::query()
            ->with('lead.customer', 'lead.serviceType')
            ->where('status', AppointmentStatus::Confirmed)
            ->where('ends_at', '>=', now()->startOfDay())
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (Appointment $appointment) => $appointment->starts_at->format('Y-m-d'));
    }

    public function cancel(int $appointmentId, CancelAppointment $cancelAppointment): void
    {
        $appointment = Appointment::query()->where('status', AppointmentStatus::Confirmed)->findOrFail($appointmentId);

        $cancelAppointment->handle($appointment);

        Flux::toast(text: __('Rendez-vous annulé, le client a été prévenu.'));
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <flux:heading size="xl" level="1">{{ __('Agenda') }}</flux:heading>

    @forelse ($this->days as $day => $appointments)
        <section wire:key="day-{{ $day }}" class="space-y-2">
            <flux:heading size="sm" class="text-zinc-500">{{ ucfirst(\Carbon\CarbonImmutable::parse($day)->translatedFormat('l j F')) }}</flux:heading>
            @foreach ($appointments as $appointment)
                <div wire:key="appointment-{{ $appointment->id }}" class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ route('app.leads.show', $appointment->lead) }}" wire:navigate>
                            <p class="text-lg font-semibold">{{ $appointment->starts_at->format('G\hi') }} – {{ $appointment->ends_at->format('G\hi') }}</p>
                            <p>{{ $appointment->lead->customer->name }} · {{ $appointment->lead->title() }}</p>
                            <p class="text-sm text-zinc-500">{{ $appointment->lead->customer->address }} {{ $appointment->lead->customer->postcode }}</p>
                        </a>
                        @if ($appointment->customer_confirmed_at)
                            <flux:badge color="green" size="sm">{{ __('Client confirmé') }}</flux:badge>
                        @endif
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($appointment->lead->customer->phone)
                            <flux:button size="sm" icon="phone" href="tel:{{ $appointment->lead->customer->phone }}">{{ __('Appeler') }}</flux:button>
                        @endif
                        <flux:button size="sm" icon="arrows-right-left" :href="route('app.leads.show', $appointment->lead)" wire:navigate>{{ __('Déplacer') }}</flux:button>
                        <flux:button size="sm" icon="x-mark" variant="ghost" wire:click="cancel({{ $appointment->id }})" wire:confirm="{{ __('Annuler ce rendez-vous ? Le client sera prévenu.') }}">{{ __('Annuler') }}</flux:button>
                    </div>
                </div>
            @endforeach
        </section>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center text-zinc-500 dark:border-zinc-700">
            {{ __('Aucun rendez-vous à venir.') }}
        </div>
    @endforelse
</div>
