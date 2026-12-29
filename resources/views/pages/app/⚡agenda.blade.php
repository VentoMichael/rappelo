<?php

use App\Actions\Leads\CancelAppointment;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Support\ClockTime;
use Carbon\CarbonImmutable;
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

        $isReachable = $appointment->lead->customer->canBeReached();
        $cancelAppointment->handle($appointment);

        $isReachable
            ? Flux::toast(text: __('Rendez-vous annulé, le client a été prévenu.'))
            : Flux::toast(variant: 'warning', text: __('Rendez-vous annulé, mais le client n\'a pas pu être prévenu : appelez-le.'));
    }

    /**
     * "Aujourd'hui", "Demain" or the full weekday and date.
     */
    public function dayLabel(string $day): string
    {
        $date = CarbonImmutable::parse($day);

        return match (true) {
            $date->isToday() => __('Aujourd\'hui'),
            $date->isTomorrow() => __('Demain'),
            default => ucfirst($date->translatedFormat('l j F')),
        };
    }

    public function directionsUrl(Appointment $appointment): string
    {
        $customer = $appointment->lead->customer;

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode(trim($customer->address.' '.$customer->postcode));
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-6">
    @php($total = $this->days->sum(fn ($appointments) => $appointments->count()))
    <x-page-header
        :title="__('Agenda')"
        :subtitle="$total > 0 ? trans_choice(':count rendez-vous à venir|:count rendez-vous à venir', $total, ['count' => $total]) : null"
    >
        <flux:button variant="primary" icon="plus" :href="route('app.agenda.create')" wire:navigate>{{ __('Nouveau rendez-vous') }}</flux:button>
    </x-page-header>

    @forelse ($this->days as $day => $appointments)
        @php($date = \Carbon\CarbonImmutable::parse($day))
        <section wire:key="day-{{ $day }}" aria-labelledby="day-{{ $day }}-title" class="space-y-3">
            <h2 id="day-{{ $day }}-title" class="flex items-baseline gap-2 px-1">
                <span @class(['text-base font-semibold', 'text-brand-700 dark:text-brand-300' => $date->isToday(), 'text-zinc-900 dark:text-white' => ! $date->isToday()])>{{ $this->dayLabel($day) }}</span>
                @if ($date->isToday() || $date->isTomorrow())
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ ucfirst($date->translatedFormat('l j F')) }}</span>
                @endif
                <span class="ms-auto text-xs font-medium text-zinc-500 tabular-nums dark:text-zinc-400">{{ trans_choice(':count rendez-vous|:count rendez-vous', $appointments->count(), ['count' => $appointments->count()]) }}</span>
            </h2>

            @foreach ($appointments as $appointment)
                @php($customer = $appointment->lead->customer)
                @php($isPast = $appointment->ends_at->isPast())
                <article wire:key="appointment-{{ $appointment->id }}" @class([
                    'rounded-2xl border border-zinc-200 shadow-xs dark:border-zinc-800',
                    'bg-zinc-50 dark:bg-zinc-900/60' => $isPast,
                    'bg-white dark:bg-zinc-900' => ! $isPast,
                ])>
                    <a href="{{ route('app.leads.show', $appointment->lead) }}" wire:navigate class="flex gap-4 rounded-t-2xl p-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:p-5">
                        <div class="w-16 shrink-0 border-e border-zinc-100 pe-3 dark:border-zinc-800">
                            <p class="text-lg font-semibold tabular-nums text-zinc-900 dark:text-white">{{ ClockTime::format($appointment->starts_at) }}</p>
                            <p class="text-sm tabular-nums text-zinc-500 dark:text-zinc-400">{{ ClockTime::format($appointment->ends_at) }}</p>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-zinc-900 dark:text-white">{{ $customer->name }}</p>
                            <p class="truncate text-sm text-zinc-600 dark:text-zinc-300">{{ $appointment->lead->title() }}</p>
                            @if ($customer->address || $customer->postcode)
                                <p class="mt-1.5 flex items-start gap-1 text-sm text-zinc-500 dark:text-zinc-400">
                                    <flux:icon.map-pin variant="micro" class="mt-0.5 shrink-0" />
                                    <span>{{ $customer->address }} {{ $customer->postcode }}</span>
                                </p>
                            @endif
                            @if ($isPast)
                                <flux:badge size="sm" color="zinc" class="mt-2">{{ __('Passé') }}</flux:badge>
                            @elseif ($appointment->customer_confirmed_at)
                                <flux:badge size="sm" color="green" icon="check" class="mt-2">{{ __('Client confirmé') }}</flux:badge>
                            @endif
                        </div>
                    </a>

                    <div class="flex flex-wrap items-center gap-2 border-t border-zinc-100 px-4 py-3 sm:px-5 dark:border-zinc-800">
                        @if ($customer->phone)
                            <flux:button size="sm" icon="phone" href="tel:{{ $customer->phone }}" class="max-sm:flex-1">{{ __('Appeler') }}</flux:button>
                        @endif
                        @if ($customer->address)
                            <flux:button size="sm" icon="map" :href="$this->directionsUrl($appointment)" target="_blank" rel="noopener" class="max-sm:flex-1">{{ __('Itinéraire') }}</flux:button>
                        @endif
                        <div class="flex gap-1 max-sm:w-full max-sm:justify-between sm:ms-auto">
                            <flux:button size="sm" variant="ghost" icon="arrows-right-left" :href="route('app.leads.show', $appointment->lead)" wire:navigate>{{ __('Déplacer') }}</flux:button>
                            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="cancel({{ $appointment->id }})" wire:confirm="{{ __('Annuler ce rendez-vous ? Le client sera prévenu.') }}">{{ __('Annuler') }}</flux:button>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>
    @empty
        <x-empty-state icon="calendar-days" :title="__('Aucun rendez-vous à venir')" :description="__('Quand un client choisit un de vos créneaux, ou quand vous ajoutez un rendez-vous, il apparaît ici, jour par jour.')">
            <flux:button :href="route('app.leads')" wire:navigate icon="inbox">{{ __('Voir mes demandes') }}</flux:button>
        </x-empty-state>
    @endforelse
</div>
