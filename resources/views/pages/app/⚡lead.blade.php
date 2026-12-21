<?php

use App\Actions\Leads\DeclineLead;
use App\Actions\Leads\ProposeSlots;
use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Demande')] class extends Component {
    public Lead $lead;

    /** @var list<string> */
    public array $proposedTimes = ['', '', ''];

    public string $declineMessage = '';

    public string $internalNote = '';

    public function mount(Lead $lead): void
    {
        $this->lead = $lead;
        $this->internalNote = (string) $lead->internal_note;
        $this->declineMessage = DeclineLead::defaultMessage();

        if ($lead->opened_at === null) {
            $lead->update(['opened_at' => now()]);
        }
    }

    /**
     * @return list<CarbonImmutable>
     */
    #[Computed]
    public function suggestions(): array
    {
        return $this->lead->company->suggestedSlots($this->lead->serviceType->duration_minutes ?? 60);
    }

    /**
     * Put a suggested time in the first empty slot.
     */
    public function useSuggestion(string $startsAt): void
    {
        $index = array_search('', $this->proposedTimes, true);

        if ($index !== false && ! in_array($startsAt, $this->proposedTimes, true)) {
            $this->proposedTimes[$index] = $startsAt;
        }
    }

    public function clearSlot(int $index): void
    {
        $this->proposedTimes[$index] = '';
    }

    public function proposeSlots(ProposeSlots $proposeSlots): void
    {
        $this->authorizeOpen();

        $this->validate([
            'proposedTimes' => ['array', 'size:3'],
            'proposedTimes.0' => ['required', 'date', 'after:now'],
            'proposedTimes.1' => ['nullable', 'date', 'after:now'],
            'proposedTimes.2' => ['nullable', 'date', 'after:now'],
        ], [
            'proposedTimes.0.required' => __('Proposez au moins un créneau.'),
            'proposedTimes.*.after' => __('Les créneaux doivent être dans le futur.'),
        ]);

        $startTimes = collect($this->proposedTimes)
            ->filter()
            ->unique()
            ->map(fn (string $slot) => CarbonImmutable::parse($slot))
            ->sort()
            ->values()
            ->all();

        $proposeSlots->handle($this->lead, $startTimes);

        $this->proposedTimes = ['', '', ''];
        $this->lead->refresh();

        Flux::toast(variant: 'success', text: __('Créneaux envoyés au client.'));
    }

    public function promiseCallback(): void
    {
        $this->authorizeOpen();

        $this->lead->update(['status' => LeadStatus::CallingBack, 'callback_promised_at' => now()]);

        Flux::toast(text: __('Noté : vous rappelez le client.'));
    }

    public function decline(DeclineLead $declineLead): void
    {
        $this->authorizeOpen();

        $this->validate(['declineMessage' => ['required', 'string', 'max:480']]);

        $declineLead->handle($this->lead, $this->declineMessage);

        Flux::modal('decline')->close();
        Flux::toast(text: __('Demande refusée, le client a été prévenu.'));
    }

    public function markDone(): void
    {
        $this->lead->update(['status' => LeadStatus::Done]);
        $this->lead->appointment?->update(['status' => AppointmentStatus::Done]);

        Flux::toast(variant: 'success', text: __('Intervention terminée.'));
    }

    public function saveNote(): void
    {
        $this->validate(['internalNote' => ['nullable', 'string', 'max:2000']]);

        $this->lead->update(['internal_note' => $this->internalNote]);

        Flux::toast(text: __('Note enregistrée.'));
    }

    public function formatPhone(?string $phone): string
    {
        return PhoneNumber::format($phone);
    }

    private function authorizeOpen(): void
    {
        abort_unless($this->lead->status->isOpen(), 403);
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <div>
        <flux:link :href="route('app.leads')" wire:navigate class="text-sm">← {{ __('Demandes') }}</flux:link>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <flux:heading size="xl" level="1">{{ $lead->customer->name }}</flux:heading>
            @if ($lead->is_urgent)
                <flux:badge color="amber">{{ __('Urgent') }}</flux:badge>
            @endif
            <flux:badge :color="$lead->status->color()">{{ $lead->status->label() }}</flux:badge>
        </div>
        <flux:text class="mt-1">
            {{ $lead->title() }} · {{ __(':day à :time', ['day' => $lead->created_at->translatedFormat('l j F'), 'time' => $lead->created_at->format('G\hi')]) }} · {{ $lead->source->label() }}
        </flux:text>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        @if ($lead->customer->phone)
            <flux:button icon="phone" variant="primary" href="tel:{{ $lead->customer->phone }}">{{ __('Appeler :phone', ['phone' => $this->formatPhone($lead->customer->phone)]) }}</flux:button>
        @endif
        @if ($lead->customer->email)
            <flux:button icon="envelope" href="mailto:{{ $lead->customer->email }}">{{ $lead->customer->email }}</flux:button>
        @endif
    </div>

    <flux:card class="space-y-4">
        <div>
            <flux:heading>{{ __('Demande') }}</flux:heading>
            <p class="mt-2 whitespace-pre-line">{{ $lead->description }}</p>
        </div>

        @if (filled($lead->triage_answers))
            <dl class="grid gap-2 text-sm">
                @foreach ($lead->triage_answers as $question => $answer)
                    <div wire:key="triage-{{ $loop->index }}" class="flex justify-between gap-4 rounded-lg bg-zinc-50 px-3 py-2 dark:bg-zinc-800">
                        <dt class="text-zinc-600 dark:text-zinc-300">{{ $question }}</dt>
                        <dd class="font-semibold">{{ __($answer) }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @if ($lead->photos->isNotEmpty())
            <div class="grid grid-cols-3 gap-2">
                @foreach ($lead->photos as $photo)
                    <a wire:key="photo-{{ $photo->id }}" href="{{ route('app.photos.show', $photo) }}" target="_blank">
                        <img src="{{ route('app.photos.show', $photo) }}" alt="{{ __('Photo envoyée par le client') }}" class="aspect-square w-full rounded-lg object-cover" loading="lazy">
                    </a>
                @endforeach
            </div>
        @endif

        <div class="text-sm">
            <p>{{ $lead->customer->address }} {{ $lead->customer->postcode }}</p>
            @unless ($lead->company->servesPostcode($lead->customer->postcode))
                <p class="mt-1 font-medium text-amber-700">{{ __('Hors de votre zone habituelle.') }}</p>
            @endunless
            @if ($lead->customer->address)
                <flux:link class="mt-1 inline-block" target="_blank" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($lead->customer->address.' '.$lead->customer->postcode) }}">{{ __('Itinéraire') }}</flux:link>
            @endif
        </div>
    </flux:card>

    @if ($lead->status === LeadStatus::Confirmed && $lead->appointment)
        <flux:callout icon="calendar-days" color="green">
            <flux:callout.heading>{{ __('Rendez-vous : :date', ['date' => $lead->appointment->label()]) }}</flux:callout.heading>
            <flux:callout.text>
                @if ($lead->appointment->customer_confirmed_at)
                    {{ __('Confirmé par le client.') }}
                @endif
            </flux:callout.text>
        </flux:callout>
    @endif

    @if ($lead->status === LeadStatus::SlotsProposed)
        <flux:callout icon="clock" color="violet">
            <flux:callout.heading>{{ __('En attente du choix du client') }}</flux:callout.heading>
            <flux:callout.text>
                @foreach ($lead->slotProposals as $slot)
                    <span wire:key="proposed-{{ $slot->id }}" class="block">{{ $slot->label() }}</span>
                @endforeach
            </flux:callout.text>
        </flux:callout>
    @endif

    @if ($lead->status->isOpen())
        <flux:card class="space-y-4">
            <div>
                <flux:heading>{{ $lead->status === LeadStatus::Confirmed || $lead->status === LeadStatus::SlotsProposed ? __('Proposer d\'autres créneaux') : __('Proposer des créneaux') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Touchez une suggestion, ou choisissez une date. Le client reçoit un SMS et choisit.') }}</flux:text>
            </div>

            @if ($this->suggestions !== [])
                <div class="flex flex-wrap gap-2">
                    @foreach ($this->suggestions as $suggestion)
                        <flux:button wire:key="suggestion-{{ $loop->index }}" size="sm" wire:click="useSuggestion('{{ $suggestion->format('Y-m-d\TH:i') }}')">
                            {{ ucfirst($suggestion->translatedFormat('D j M')) }} {{ $suggestion->format('G\hi') }}
                        </flux:button>
                    @endforeach
                </div>
            @endif

            <form wire:submit="proposeSlots" class="space-y-3">
                @foreach ($proposedTimes as $index => $proposedTime)
                    <div wire:key="slot-{{ $index }}" class="flex items-end gap-2">
                        <flux:input type="datetime-local" wire:model="proposedTimes.{{ $index }}" :label="__('Créneau :number', ['number' => $index + 1])" class="flex-1" />
                        @if ($proposedTime !== '')
                            <flux:button icon="x-mark" variant="ghost" wire:click="clearSlot({{ $index }})" :aria-label="__('Effacer')" />
                        @endif
                    </div>
                @endforeach
                <flux:error name="proposedTimes" /><flux:error name="proposedTimes.0" />

                <flux:button type="submit" variant="primary" icon="paper-airplane" class="w-full">{{ __('Envoyer les créneaux au client') }}</flux:button>
            </form>
        </flux:card>

        <div class="grid gap-3 sm:grid-cols-3">
            @if ($lead->status === LeadStatus::New)
                <flux:button icon="phone-arrow-up-right" wire:click="promiseCallback">{{ __('Je rappelle') }}</flux:button>
            @endif
            @if ($lead->status === LeadStatus::Confirmed)
                <flux:button icon="check" wire:click="markDone">{{ __('Intervention terminée') }}</flux:button>
            @endif
            <flux:modal.trigger name="decline">
                <flux:button icon="x-circle" variant="danger">{{ __('Refuser') }}</flux:button>
            </flux:modal.trigger>
        </div>
    @endif

    <flux:card>
        <form wire:submit="saveNote" class="space-y-3">
            <flux:textarea wire:model="internalNote" :label="__('Note interne')" :description="__('Visible par vous seul.')" rows="3" />
            <flux:button type="submit" size="sm">{{ __('Enregistrer la note') }}</flux:button>
        </form>
    </flux:card>

    <flux:modal name="decline" class="md:w-[28rem]">
        <form wire:submit="decline" class="space-y-4">
            <flux:heading size="lg">{{ __('Refuser la demande') }}</flux:heading>
            <flux:textarea wire:model="declineMessage" :label="__('Message envoyé au client')" rows="5" />
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Annuler') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="danger">{{ __('Refuser et prévenir') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
