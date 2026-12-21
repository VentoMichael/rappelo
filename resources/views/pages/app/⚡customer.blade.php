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

    public function formatPhone(?string $phone): string
    {
        return PhoneNumber::format($phone);
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <div>
        <flux:link :href="route('app.customers')" wire:navigate class="text-sm">← {{ __('Clients') }}</flux:link>
        <flux:heading size="xl" level="1" class="mt-2">{{ $customer->name }}</flux:heading>
        <flux:text class="mt-1">{{ __('Client depuis le :date', ['date' => $customer->first_seen_at?->translatedFormat('j F Y')]) }}</flux:text>
    </div>

    <flux:card class="space-y-2">
        @if ($customer->phone)
            <p><flux:link href="tel:{{ $customer->phone }}">{{ $this->formatPhone($customer->phone) }}</flux:link></p>
        @endif
        @if ($customer->email)
            <p><flux:link href="mailto:{{ $customer->email }}">{{ $customer->email }}</flux:link></p>
        @endif
        <p>{{ $customer->address }} {{ $customer->postcode }}</p>
    </flux:card>

    <flux:card>
        <form wire:submit="saveNotes" class="space-y-3">
            <flux:textarea wire:model="notes" :label="__('Notes')" rows="3" />
            <flux:button type="submit" size="sm">{{ __('Enregistrer') }}</flux:button>
        </form>
    </flux:card>

    <section class="space-y-2">
        <flux:heading>{{ __('Historique') }}</flux:heading>
        @foreach ($customer->leads as $lead)
            <a wire:key="lead-{{ $lead->id }}" href="{{ route('app.leads.show', $lead) }}" wire:navigate class="block rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-medium">{{ $lead->title() }}</span>
                    <flux:badge :color="$lead->status->color()" size="sm">{{ $lead->status->label() }}</flux:badge>
                </div>
                <p class="mt-1 text-sm text-zinc-500">{{ $lead->created_at->translatedFormat('j F Y') }}@if ($lead->appointment) · {{ __('RDV :date', ['date' => $lead->appointment->label()]) }}@endif</p>
                <p class="mt-1 line-clamp-2 text-sm">{{ $lead->description }}</p>
            </a>
        @endforeach
    </section>
</div>
