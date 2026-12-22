<?php

use App\Models\Customer;
use App\Support\PhoneNumber;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Client')] class extends Component {
    public Customer $customer;

    public string $notes = '';

    public function mount(Customer $customer): void
    {
        $this->customer = $customer->load(['leads' => fn ($query) => $query->latest()->with('serviceType', 'appointment')]);
        $this->notes = (string) $customer->notes;
    }

    public function saveNotes(): void
    {
        $this->validate(['notes' => ['nullable', 'string', 'max:2000']]);

        $this->customer->update(['notes' => $this->notes]);

        Flux::toast(text: __('Note enregistrée.'));
    }

}; ?>

<div class="mx-auto w-full max-w-5xl space-y-6">
    <x-page-header
        :title="$customer->name"
        :subtitle="$customer->first_seen_at ? __('Client depuis le :date', ['date' => $customer->first_seen_at->translatedFormat('j F Y')]) : null"
        :back="route('app.customers')"
        :back-label="__('Clients')"
    >
        <flux:button icon="plus" :href="route('app.agenda.create', ['client' => $customer->id])" wire:navigate>{{ __('Nouveau rendez-vous') }}</flux:button>
    </x-page-header>

    <div class="flex flex-col gap-6 lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <section aria-labelledby="history-title" class="order-2 space-y-3 lg:order-1">
            <h2 id="history-title" class="flex items-baseline justify-between gap-2 px-1">
                <span class="text-base font-semibold text-zinc-900 dark:text-white">{{ __('Historique') }}</span>
                <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count demande|:count demandes', $customer->leads->count(), ['count' => $customer->leads->count()]) }}</span>
            </h2>

            @forelse ($customer->leads as $lead)
                <x-card as="a" padding="p-4 sm:p-5" wire:key="lead-{{ $lead->id }}" href="{{ route('app.leads.show', $lead) }}" wire:navigate class="block transition hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-zinc-900 dark:text-white">{{ $lead->title() }}</p>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ ucfirst($lead->created_at->translatedFormat('l j F Y')) }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap justify-end gap-1.5">
                            @if ($lead->is_urgent)
                                <flux:badge size="sm" color="red" icon="exclamation-triangle">{{ __('Urgent') }}</flux:badge>
                            @endif
                            <flux:badge :color="$lead->status->color()" size="sm">{{ $lead->status->label() }}</flux:badge>
                        </div>
                    </div>
                    @if (filled($lead->description))
                        <p class="mt-2 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $lead->description }}</p>
                    @endif
                    @if ($lead->appointment)
                        <p class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-zinc-50 px-2.5 py-1 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                            <flux:icon.calendar-days variant="micro" class="text-zinc-400" />
                            {{ __('RDV :date', ['date' => $lead->appointment->label()]) }}
                        </p>
                    @endif
                </x-card>
            @empty
                <x-empty-state icon="inbox" :title="__('Aucune demande pour ce client')" />
            @endforelse
        </section>

        <div class="contents lg:order-2 lg:flex lg:flex-col lg:gap-6">
            <x-card padding="p-4 sm:p-5" class="order-1 space-y-3">
                <h2 class="sr-only">{{ __('Contact') }}</h2>
                @if ($customer->phone)
                    <flux:button icon="phone" variant="primary" href="tel:{{ $customer->phone }}" class="h-12! w-full text-base! tabular-nums">
                        {{ __('Appeler :phone', ['phone' => PhoneNumber::format($customer->phone)]) }}
                    </flux:button>
                @endif
                @if ($customer->email)
                    <flux:button icon="envelope" href="mailto:{{ $customer->email }}" class="w-full">
                        <span class="truncate">{{ $customer->email }}</span>
                    </flux:button>
                @endif
                @if ($customer->address || $customer->postcode)
                    <div class="flex items-start gap-3 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                        <flux:icon.map-pin class="mt-0.5 size-5 shrink-0 text-zinc-400" />
                        <p class="min-w-0 flex-1 text-sm text-zinc-900 dark:text-white">{{ $customer->address }} {{ $customer->postcode }}</p>
                    </div>
                    @if ($customer->address)
                        <flux:button icon="map" class="w-full" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($customer->address.' '.$customer->postcode) }}">
                            {{ __('Itinéraire') }}
                        </flux:button>
                    @endif
                @endif
                @if (! $customer->phone && ! $customer->email && ! $customer->address)
                    <p class="text-sm text-zinc-500">{{ __('Aucune coordonnée enregistrée.') }}</p>
                @endif
            </x-card>

            <x-card padding="p-4 sm:p-5" aria-labelledby="notes-title" class="order-3">
                <form wire:submit="saveNotes" class="space-y-3">
                    <div>
                        <h2 id="notes-title" class="flex items-center gap-1.5 text-base font-semibold text-zinc-900 dark:text-white">
                            <flux:icon.lock-closed variant="micro" class="text-zinc-400" />{{ __('Notes') }}
                        </h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Visible par vous seul.') }}</p>
                    </div>
                    <flux:textarea wire:model="notes" rows="4" :aria-label="__('Notes')" :placeholder="__('Ex. : code de la porte, chien dans le jardin, préfère être appelé le matin…')" />
                    <flux:button type="submit" size="sm" class="w-full sm:w-auto">{{ __('Enregistrer') }}</flux:button>
                </form>
            </x-card>
        </div>
    </div>
</div>
