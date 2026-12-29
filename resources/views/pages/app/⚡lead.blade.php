<?php

use App\Actions\Leads\BookAppointment;
use App\Actions\Leads\DeclineLead;
use App\Actions\Leads\ProposeSlots;
use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Support\ClockTime;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Demande')] class extends Component {
    public Lead $lead;

    /** @var list<string> */
    public array $proposedTimes = ['', '', ''];

    /**
     * The time agreed with the client, set without asking them to choose.
     */
    public string $startsAt = '';

    public string $declineMessage = '';

    public string $internalNote = '';

    /**
     * The status on the artisan's screen: the client may act in the meantime.
     */
    #[Locked]
    public string $shownStatus = '';

    public function mount(Lead $lead): void
    {
        $this->lead = $lead;
        $this->internalNote = (string) $lead->internal_note;
        $this->declineMessage = DeclineLead::defaultMessage();

        if ($lead->opened_at === null && ! session()->has('impersonator_id')) {
            $lead->update(['opened_at' => now()]);
        }
    }

    public function dehydrate(): void
    {
        $this->shownStatus = $this->lead->status->value;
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
     * How many colleagues the client is shown when this request is declined.
     */
    #[Computed]
    public function alternativesCount(): int
    {
        return $this->lead->company->alternativesFor($this->lead)->count();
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
        if ($this->hasChanged()) {
            return;
        }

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

        $duration = $this->lead->serviceType->duration_minutes ?? 60;

        foreach (array_filter($this->proposedTimes) as $index => $time) {
            $startsAt = CarbonImmutable::parse($time);

            if ($this->lead->company->isBooked($startsAt, $startsAt->addMinutes($duration), except: $this->lead)) {
                $this->addError("proposedTimes.{$index}", __('Vous avez déjà un rendez-vous à ce moment-là.'));
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $startTimes = collect($this->proposedTimes)
            ->filter()
            ->unique()
            ->map(fn (string $slot) => CarbonImmutable::parse($slot))
            ->sort()
            ->values()
            ->all();

        $isReachable = $this->lead->customer->canBeReached();
        $proposeSlots->handle($this->lead, $startTimes);

        $this->proposedTimes = ['', '', ''];
        $this->lead->refresh();
        $this->dispatch('lead-answered');

        $isReachable
            ? Flux::toast(variant: 'success', text: __('Créneaux envoyés au client.'))
            : Flux::toast(variant: 'warning', text: __('Créneaux enregistrés, mais le client n\'a pas pu être prévenu : appelez-le.'));
    }

    public function bookAppointment(BookAppointment $bookAppointment): void
    {
        if ($this->hasChanged()) {
            return;
        }

        $this->authorizeOpen();

        $this->validate(['startsAt' => ['required', 'date', 'after:now']], [
            'startsAt.required' => __('Choisissez une date et une heure.'),
            'startsAt.after' => __('Le rendez-vous doit être dans le futur.'),
        ]);

        $isReachable = $this->lead->customer->canBeReached();
        $bookAppointment->handle($this->lead, CarbonImmutable::parse($this->startsAt));

        $this->startsAt = '';
        $this->lead->refresh();
        $this->dispatch('lead-answered');

        $isReachable
            ? Flux::toast(variant: 'success', text: __('Rendez-vous fixé, le client reçoit la confirmation.'))
            : Flux::toast(variant: 'warning', text: __('Rendez-vous fixé, mais Rappelo ne peut pas écrire à ce client.'));
    }

    public function promiseCallback(): void
    {
        if ($this->hasChanged()) {
            return;
        }

        $this->authorizeOpen();

        $this->lead->update(['status' => LeadStatus::CallingBack, 'callback_promised_at' => now()]);

        Flux::toast(text: __('Noté : vous rappelez le client.'));
    }

    public function decline(DeclineLead $declineLead): void
    {
        if ($this->hasChanged()) {
            return;
        }

        $this->authorizeOpen();

        $this->validate(['declineMessage' => ['required', 'string', 'max:480']]);

        $isReachable = $this->lead->customer->canBeReached();
        $declineLead->handle($this->lead, $this->declineMessage);

        Flux::modal('decline')->close();
        $isReachable
            ? Flux::toast(text: __('Demande refusée, le client a été prévenu.'))
            : Flux::toast(variant: 'warning', text: __('Demande refusée, mais le client n\'a pas pu être prévenu : appelez-le.'));
    }

    public function markDone(): void
    {
        if ($this->hasChanged()) {
            return;
        }

        abort_unless($this->lead->status === LeadStatus::Confirmed, 403);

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


    /**
     * Readable label of a chosen slot, or null while the value is not a valid date yet.
     */
    public function slotLabel(string $startsAt): ?string
    {
        try {
            $slot = CarbonImmutable::parse($startsAt);
        } catch (Throwable) {
            return null;
        }

        return __(':day à :time', ['day' => ucfirst($slot->translatedFormat('l j F')), 'time' => ClockTime::format($slot)]);
    }

    /**
     * What happened to the request so far, latest first. Final states have no
     * reliable date, so they come on top without one.
     *
     * @return list<array{label: string, detail: string|null, at: CarbonInterface|null, icon: string, tone: string}>
     */
    #[Computed]
    public function timeline(): array
    {
        $lead = $this->lead;

        $events = collect([[
            'label' => __('Demande reçue'),
            'detail' => $lead->source->label(),
            'at' => $lead->created_at,
            'icon' => 'inbox-arrow-down',
            'tone' => 'brand',
        ]]);

        if ($lead->opened_at) {
            $events->push(['label' => __('Ouverte par vous'), 'detail' => null, 'at' => $lead->opened_at, 'icon' => 'eye', 'tone' => 'zinc']);
        }

        if ($lead->callback_promised_at) {
            $events->push(['label' => __('Vous avez promis de rappeler'), 'detail' => null, 'at' => $lead->callback_promised_at, 'icon' => 'phone-arrow-up-right', 'tone' => 'amber']);
        }

        $proposals = $lead->slotProposals;

        if ($proposals->isNotEmpty()) {
            $events->push([
                'label' => trans_choice(':count créneau proposé au client|:count créneaux proposés au client', $proposals->count(), ['count' => $proposals->count()]),
                'detail' => null,
                'at' => $proposals->min('created_at'),
                'icon' => 'calendar-days',
                'tone' => 'amber',
            ]);
        }

        $appointment = $lead->appointment;

        if ($appointment) {
            $events->push(['label' => $lead->hasChosenAppointment() ? __('Le client a choisi un créneau') : __('Rendez-vous fixé par vous'), 'detail' => $appointment->label(), 'at' => $appointment->created_at, 'icon' => 'calendar-days', 'tone' => 'green']);

            if ($appointment->reminder_sent_at) {
                $events->push(['label' => __('Rappel envoyé au client'), 'detail' => null, 'at' => $appointment->reminder_sent_at, 'icon' => 'bell-alert', 'tone' => 'zinc']);
            }

            if ($appointment->customer_confirmed_at) {
                $events->push(['label' => __('Le client a confirmé sa présence'), 'detail' => null, 'at' => $appointment->customer_confirmed_at, 'icon' => 'check-circle', 'tone' => 'green']);
            }

            if ($appointment->status === AppointmentStatus::Cancelled) {
                $events->push(['label' => __('Rendez-vous annulé'), 'detail' => null, 'at' => $appointment->updated_at, 'icon' => 'x-circle', 'tone' => 'red']);
            }
        }

        $events = $events->sortBy(fn (array $event) => $event['at'])->values();

        $finalEvent = match ($lead->status) {
            LeadStatus::Declined => ['label' => __('Demande refusée, le client a été prévenu'), 'detail' => null, 'at' => null, 'icon' => 'x-circle', 'tone' => 'red'],
            LeadStatus::Cancelled => ['label' => __('Demande annulée'), 'detail' => null, 'at' => null, 'icon' => 'x-circle', 'tone' => 'red'],
            LeadStatus::Done => ['label' => __('Intervention terminée'), 'detail' => null, 'at' => null, 'icon' => 'check-circle', 'tone' => 'green'],
            default => null,
        };

        return $events->when($finalEvent, fn ($events) => $events->push($finalEvent))->reverse()->values()->all();
    }

    /**
     * The client chose a time or cancelled while this page was open: show the
     * new state first, so the artisan does not undo it without knowing.
     */
    private function hasChanged(): bool
    {
        if ($this->lead->status->value === $this->shownStatus) {
            return false;
        }

        Flux::modal('decline')->close();
        Flux::toast(variant: 'warning', text: __('Cette demande vient de changer. Vérifiez où elle en est avant de continuer.'));

        return true;
    }

    private function authorizeOpen(): void
    {
        abort_unless($this->lead->status->isOpen(), 403);
    }
}; ?>

@php
    $customer = $lead->customer;
    $isOpen = $lead->status->isOpen();
    $isMovingSlots = $lead->status === LeadStatus::Confirmed || $lead->status === LeadStatus::SlotsProposed;
    $toneClasses = [
        'brand' => 'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300',
        'zinc' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300',
        'amber' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
        'green' => 'bg-green-50 text-green-700 dark:bg-green-500/15 dark:text-green-300',
        'red' => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    ];
    $choiceRow = 'flex w-full min-h-16 items-center gap-3 px-4 py-3 text-start transition hover:bg-zinc-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-60 sm:px-5 dark:hover:bg-zinc-800/60';
@endphp

<div class="mx-auto w-full max-w-5xl space-y-6">
    <x-page-header :title="$customer->name" :back="route('app.leads')" :back-label="__('Demandes')">
        <x-slot:meta>
            <p class="mt-1 text-base font-medium text-zinc-700 dark:text-zinc-200">{{ $lead->title() }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($lead->is_urgent)
                    <flux:badge color="red" icon="exclamation-triangle">{{ __('Urgent') }}</flux:badge>
                @endif
                <flux:badge :color="$lead->status->color()">{{ $lead->status->label() }}</flux:badge>
                <span class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Reçue le :date', ['date' => __(':day à :time', ['day' => $lead->created_at->translatedFormat('l j F'), 'time' => ClockTime::format($lead->created_at)])]) }}
                    · {{ $lead->source->label() }}
                </span>
            </div>
        </x-slot:meta>
    </x-page-header>

    <div class="flex flex-col gap-6 lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        {{-- Main column: state, the request itself, what to do next. --}}
        <div class="contents lg:flex lg:flex-col lg:gap-6">
            {{-- Where the request stands --}}
            @if (! $isOpen)
                <section class="order-2 flex gap-3 rounded-2xl border border-zinc-200 bg-zinc-50 p-4 sm:p-5 dark:border-zinc-800 dark:bg-zinc-900/60">
                    <div @class([
                        'flex size-10 shrink-0 items-center justify-center rounded-full',
                        'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-300' => $lead->status === LeadStatus::Done,
                        'bg-zinc-200 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => $lead->status !== LeadStatus::Done,
                    ])>
                        <flux:icon :name="$lead->status === LeadStatus::Done ? 'check-circle' : 'x-circle'" class="size-6" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold text-zinc-900 dark:text-white">
                            @switch($lead->status)
                                @case(LeadStatus::Done) {{ __('Intervention terminée') }} @break
                                @case(LeadStatus::Declined) {{ __('Demande refusée') }} @break
                                @default {{ __('Demande annulée') }}
                            @endswitch
                        </h2>
                        <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Cette demande est terminée. Il n\'y a plus rien à faire.') }}</p>
                        @if ($lead->status === LeadStatus::Declined && filled($lead->decline_message))
                            <figure class="mt-3 rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                                <figcaption class="text-xs font-medium text-zinc-500">{{ __('Message envoyé au client') }}</figcaption>
                                <blockquote class="mt-1 text-sm text-zinc-700 dark:text-zinc-300">{{ $lead->decline_message }}</blockquote>
                            </figure>
                        @endif
                    </div>
                </section>
            @elseif ($lead->status === LeadStatus::Confirmed && $lead->appointment)
                <flux:callout icon="calendar-days" color="green" class="order-2">
                    <flux:callout.heading>{{ __('Rendez-vous : :date', ['date' => $lead->appointment->label()]) }}</flux:callout.heading>
                    <flux:callout.text>
                        @if ($lead->appointment->customer_confirmed_at)
                            {{ __('Confirmé par le client.') }}
                        @elseif ($lead->appointment->reminder_sent_at)
                            {{ __('Rappel envoyé au client, en attente de sa confirmation.') }}
                        @else
                            {{ $lead->hasChosenAppointment() ? __('Le client a choisi ce moment.') : __('Vous avez fixé ce moment.') }}
                        @endif
                    </flux:callout.text>
                </flux:callout>
            @elseif ($lead->status === LeadStatus::SlotsProposed)
                <flux:callout icon="clock" color="amber" class="order-2">
                    <flux:callout.heading>{{ __('En attente du choix du client') }}</flux:callout.heading>
                    <flux:callout.text>
                        <span class="block">{{ __('Le client a reçu vos créneaux et choisit celui qui lui convient.') }}</span>
                        <span class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($lead->slotProposals as $slot)
                                @php($isTaken = $lead->isSlotTaken($slot))
                                <span wire:key="proposed-{{ $slot->id }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white/80 px-2.5 py-1 text-sm font-medium tabular-nums text-amber-900 ring-1 ring-amber-200 dark:bg-zinc-900/50 dark:text-amber-100 dark:ring-amber-500/30">
                                    @if ($isTaken)
                                        <s class="opacity-70">{{ $slot->label() }}</s> {{ __('Déjà pris') }}
                                    @else
                                        {{ $slot->label() }}
                                    @endif
                                </span>
                            @endforeach
                        </span>
                    </flux:callout.text>
                </flux:callout>
            @elseif ($lead->status === LeadStatus::CallingBack)
                <flux:callout icon="phone-arrow-up-right" color="amber" class="order-2">
                    <flux:callout.heading>{{ __('Vous avez promis de rappeler ce client') }}</flux:callout.heading>
                    <flux:callout.text>{{ __('Appelez-le, puis fixez le rendez-vous ci-dessous.') }}</flux:callout.text>
                </flux:callout>
            @endif

            {{-- The request: description, answers, photos --}}
            <x-card aria-labelledby="request-title" class="order-3 space-y-5">
                <x-section-title id="request-title" :title="__('La demande')" />

                @if (filled($lead->description))
                    <p class="-mt-2 text-base leading-relaxed whitespace-pre-line text-zinc-800 dark:text-zinc-200">{{ $lead->description }}</p>
                @else
                    <p class="-mt-2 text-zinc-500 dark:text-zinc-400">{{ __('Aucune description.') }}</p>
                @endif

                @if (filled($lead->triage_answers))
                    <div>
                        <h3 class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Réponses du client') }}</h3>
                        <dl class="mt-2 divide-y divide-zinc-200/70 rounded-xl bg-zinc-50 dark:divide-zinc-700/70 dark:bg-zinc-800/60">
                            @foreach ($lead->triage_answers as $question => $answer)
                                <div wire:key="triage-{{ $loop->index }}" class="flex items-start justify-between gap-4 px-3.5 py-2.5 text-sm">
                                    <dt class="text-zinc-600 dark:text-zinc-300">{{ $question }}</dt>
                                    <dd class="shrink-0 text-end font-semibold text-zinc-900 dark:text-white">{{ __($answer) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif

                @if ($lead->photos->isNotEmpty())
                    @php($photoUrls = $lead->photos->map(fn ($photo) => route('app.photos.show', $photo))->values())
                    <div
                        x-data="{ photos: @js($photoUrls), current: null }"
                        x-on:keydown.escape.window="current = null"
                        x-on:keydown.arrow-right.window="if (current !== null) current = (current + 1) % photos.length"
                        x-on:keydown.arrow-left.window="if (current !== null) current = (current - 1 + photos.length) % photos.length"
                    >
                        <h3 class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                            {{ trans_choice(':count photo du client|:count photos du client', $lead->photos->count(), ['count' => $lead->photos->count()]) }}
                        </h3>
                        <div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-4">
                            @foreach ($photoUrls as $photoUrl)
                                <button
                                    type="button"
                                    wire:key="photo-{{ $loop->index }}"
                                    x-on:click="current = {{ $loop->index }}; $nextTick(() => $refs.close.focus())"
                                    class="group relative aspect-square overflow-hidden rounded-xl bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 dark:bg-zinc-800"
                                >
                                    <img src="{{ $photoUrl }}" alt="{{ __('Photo :number envoyée par le client', ['number' => $loop->iteration]) }}" class="size-full object-cover transition group-hover:scale-105" loading="lazy">
                                    <span class="sr-only">{{ __('Agrandir') }}</span>
                                </button>
                            @endforeach
                        </div>

                        <div
                            x-show="current !== null"
                            x-cloak
                            x-transition.opacity
                            role="dialog"
                            aria-modal="true"
                            aria-label="{{ __('Photo envoyée par le client') }}"
                            class="fixed inset-0 z-50 flex flex-col bg-black/90"
                            x-on:click.self="current = null"
                        >
                            <div class="flex items-center justify-between p-3 text-white">
                                <span class="text-sm tabular-nums" x-text="(current + 1) + ' / ' + photos.length"></span>
                                <button type="button" x-ref="close" x-on:click="current = null" class="flex size-11 items-center justify-center rounded-full bg-white/10 hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-white" aria-label="{{ __('Fermer') }}">
                                    <flux:icon.x-mark />
                                </button>
                            </div>
                            <div class="flex min-h-0 flex-1 items-center justify-center px-3 pb-6" x-on:click.self="current = null">
                                <img x-bind:src="current !== null ? photos[current] : ''" alt="{{ __('Photo envoyée par le client') }}" class="max-h-full max-w-full rounded-lg object-contain">
                            </div>
                            <template x-if="photos.length > 1">
                                <div class="flex justify-center gap-3 pb-[calc(1.5rem+env(safe-area-inset-bottom))]">
                                    <button type="button" x-on:click="current = (current - 1 + photos.length) % photos.length" class="flex size-12 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-white" aria-label="{{ __('Photo précédente') }}">
                                        <flux:icon.chevron-left />
                                    </button>
                                    <button type="button" x-on:click="current = (current + 1) % photos.length" class="flex size-12 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-white" aria-label="{{ __('Photo suivante') }}">
                                        <flux:icon.chevron-right />
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                @endif
            </x-card>

            {{-- Next step: clear choices, the slot form only opens when asked --}}
            @if ($isOpen)
                <x-card padding="" aria-labelledby="next-step-title" class="order-4 overflow-hidden" x-data="{ panel: null }" x-on:lead-answered.window="panel = null">
                    <div class="px-4 pt-4 pb-3 sm:px-5 sm:pt-5">
                        <x-section-title id="next-step-title" :title="__('Que voulez-vous faire ?')" :subtitle="__('Choisissez la suite à donner à cette demande.')" />
                    </div>

                    <ul class="divide-y divide-zinc-100 border-t border-zinc-100 dark:divide-zinc-800 dark:border-zinc-800">
                        <li>
                            <button type="button" class="{{ $choiceRow }}" x-on:click="panel = panel === 'slots' ? null : 'slots'" x-bind:aria-expanded="panel === 'slots'" aria-controls="slots-panel">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $toneClasses['brand'] }}"><flux:icon.calendar-days class="size-5" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-zinc-900 dark:text-white">{{ $isMovingSlots ? __('Proposer d\'autres créneaux') : __('Proposer des créneaux') }}</span>
                                    <span class="block text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ $lead->status === LeadStatus::Confirmed ? __('Pour déplacer le rendez-vous : l\'actuel est annulé et le client choisit un nouveau moment.') : __('Le client reçoit vos propositions et choisit en un clic.') }}
                                    </span>
                                </span>
                                <flux:icon.chevron-down variant="mini" class="shrink-0 text-zinc-400 transition-transform" x-bind:class="panel === 'slots' && 'rotate-180'" />
                            </button>

                            <div id="slots-panel" x-show="panel === 'slots'" x-cloak class="space-y-5 border-t border-zinc-100 bg-zinc-50/70 px-4 py-5 sm:px-5 dark:border-zinc-800 dark:bg-zinc-800/30">
                                @unless ($customer->canBeReached())
                                    <flux:callout variant="warning" icon="phone">
                                        <flux:callout.text>{{ __('Rappelo ne peut pas écrire à ce client : pas de GSM belge ni d\'e-mail, ou vos SMS sont épuisés. Appelez-le pour fixer le rendez-vous.') }}</flux:callout.text>
                                    </flux:callout>
                                @endunless
                                @php($hasFreeSlot = in_array('', $proposedTimes, true))
                                @if ($this->suggestions !== [])
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Touchez un moment libre') }}</p>
                                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                            @foreach ($this->suggestions as $suggestion)
                                                @php($suggestionValue = $suggestion->format('Y-m-d\TH:i'))
                                                @php($isChosen = in_array($suggestionValue, $proposedTimes, true))
                                                <x-time-suggestion wire:key="suggestion-{{ $loop->index }}" :time="$suggestion" :chosen="$isChosen" wire:click="useSuggestion('{{ $suggestionValue }}')" :disabled="$isChosen || ! $hasFreeSlot" />
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <form wire:submit="proposeSlots" class="space-y-3">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Vos créneaux') }}</p>
                                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Un à trois moments. Ou choisissez vous-même une date.') }}</p>
                                    </div>

                                    @foreach ($proposedTimes as $index => $proposedTime)
                                        @php($slotLabel = $proposedTime !== '' ? $this->slotLabel($proposedTime) : null)
                                        <div wire:key="slot-{{ $index }}">
                                            @if ($slotLabel)
                                                <div class="flex min-h-12 items-center gap-3 rounded-xl border border-zinc-200 bg-white ps-3 pe-1 dark:border-zinc-700 dark:bg-zinc-900">
                                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white" aria-hidden="true">{{ $index + 1 }}</span>
                                                    <span class="min-w-0 flex-1 font-medium tabular-nums text-zinc-900 dark:text-white">
                                                        <span class="sr-only">{{ __('Créneau :number', ['number' => $index + 1]) }} :</span>
                                                        {{ $slotLabel }}
                                                    </span>
                                                    <flux:button icon="x-mark" variant="ghost" wire:click="clearSlot({{ $index }})" :aria-label="__('Effacer')" />
                                                </div>
                                                <flux:error name="proposedTimes.{{ $index }}" />
                                            @else
                                                <flux:input
                                                    type="datetime-local"
                                                    wire:model="proposedTimes.{{ $index }}"
                                                    :label="$index === 0 ? __('Créneau :number', ['number' => 1]) : __('Créneau :number (facultatif)', ['number' => $index + 1])"
                                                />
                                            @endif
                                        </div>
                                    @endforeach
                                    <flux:error name="proposedTimes" />

                                    <flux:button type="submit" variant="primary" icon="paper-airplane" class="w-full">{{ __('Envoyer les créneaux au client') }}</flux:button>
                                </form>
                            </div>
                        </li>

                        <li>
                            <button type="button" class="{{ $choiceRow }}" x-on:click="panel = panel === 'booking' ? null : 'booking'" x-bind:aria-expanded="panel === 'booking'" aria-controls="booking-panel">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $toneClasses['green'] }}"><flux:icon.calendar class="size-5" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-zinc-900 dark:text-white">{{ $lead->status === LeadStatus::Confirmed ? __('Déplacer le rendez-vous vous-même') : __('Fixer le rendez-vous') }}</span>
                                    <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ __('Vous êtes déjà d\'accord sur un moment, par téléphone par exemple. Le client reçoit la confirmation.') }}</span>
                                </span>
                                <flux:icon.chevron-down variant="mini" class="shrink-0 text-zinc-400 transition-transform" x-bind:class="panel === 'booking' && 'rotate-180'" />
                            </button>

                            <div id="booking-panel" x-show="panel === 'booking'" x-cloak class="space-y-5 border-t border-zinc-100 bg-zinc-50/70 px-4 py-5 sm:px-5 dark:border-zinc-800 dark:bg-zinc-800/30">
                                @if ($this->suggestions !== [])
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Touchez un moment libre') }}</p>
                                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                            @foreach ($this->suggestions as $suggestion)
                                                @php($suggestionValue = $suggestion->format('Y-m-d\TH:i'))
                                                <x-time-suggestion wire:key="booking-{{ $suggestionValue }}" :time="$suggestion" :chosen="$startsAt === $suggestionValue" wire:click="$set('startsAt', '{{ $suggestionValue }}')" />
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <form wire:submit="bookAppointment" class="space-y-3">
                                    <flux:input type="datetime-local" wire:model="startsAt" :label="$this->suggestions === [] ? __('Date et heure') : __('Ou choisissez la date et l\'heure')" />
                                    <flux:button type="submit" variant="primary" icon="check" class="w-full">{{ __('Fixer le rendez-vous') }}</flux:button>
                                </form>
                            </div>
                        </li>

                        @if ($lead->status === LeadStatus::New)
                            <li>
                                <button type="button" class="{{ $choiceRow }}" wire:click="promiseCallback" wire:loading.attr="disabled" wire:target="promiseCallback">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $toneClasses['amber'] }}"><flux:icon.phone-arrow-up-right class="size-5" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-zinc-900 dark:text-white">{{ __('Je rappelle le client') }}</span>
                                        <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ __('Vous l\'appelez vous-même. La demande passe en « Je rappelle ».') }}</span>
                                    </span>
                                    <flux:icon.chevron-right variant="mini" class="shrink-0 text-zinc-400" />
                                </button>
                            </li>
                        @endif

                        @if ($lead->status === LeadStatus::Confirmed)
                            <li>
                                <button type="button" class="{{ $choiceRow }}" wire:click="markDone" wire:loading.attr="disabled" wire:target="markDone">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $toneClasses['green'] }}"><flux:icon.check class="size-5" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-zinc-900 dark:text-white">{{ __('Intervention terminée') }}</span>
                                        <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ __('Le travail est fait : la demande est classée.') }}</span>
                                    </span>
                                    <flux:icon.chevron-right variant="mini" class="shrink-0 text-zinc-400" />
                                </button>
                            </li>
                        @endif

                        <li>
                            <flux:modal.trigger name="decline">
                                <button type="button" class="{{ $choiceRow }}">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $toneClasses['red'] }}"><flux:icon.x-circle class="size-5" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-zinc-900 dark:text-white">{{ __('Refuser la demande') }}</span>
                                        <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ $lead->status === LeadStatus::Confirmed ? __('Le rendez-vous est annulé et le client reçoit un message. Vous le relisez avant l\'envoi.') : __('Le client reçoit un message poli. Vous le relisez avant l\'envoi.') }}</span>
                                    </span>
                                    <flux:icon.chevron-right variant="mini" class="shrink-0 text-zinc-400" />
                                </button>
                            </flux:modal.trigger>
                        </li>
                    </ul>
                </x-card>
            @endif
        </div>

        {{-- Side column: contact, history, private note. Contact comes first on phones. --}}
        <div class="contents lg:flex lg:flex-col lg:gap-6">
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
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="text-zinc-900 dark:text-white">{{ $customer->address }} {{ $customer->postcode }}</p>
                            @unless ($lead->company->servesPostcode($customer->postcode))
                                <p class="mt-1 inline-flex items-center gap-1 font-medium text-amber-700 dark:text-amber-400">
                                    <flux:icon.exclamation-triangle variant="micro" />{{ __('Hors de votre zone habituelle.') }}
                                </p>
                            @endunless
                        </div>
                    </div>
                    @if ($customer->address)
                        <flux:button icon="map" class="w-full" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($customer->address.' '.$customer->postcode) }}">
                            {{ __('Itinéraire') }}
                        </flux:button>
                    @endif
                @endif
            </x-card>

            <x-card padding="p-4 sm:p-5" aria-labelledby="timeline-title" class="order-5">
                <x-section-title id="timeline-title" :title="__('Historique')" />
                <ol class="mt-4">
                    @foreach ($this->timeline as $event)
                        <li wire:key="event-{{ $loop->index }}" class="relative flex gap-3 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute start-3.5 top-8 bottom-1 w-px bg-zinc-200 dark:bg-zinc-700" aria-hidden="true"></span>
                            @endunless
                            <span class="relative flex size-7 shrink-0 items-center justify-center rounded-full {{ $toneClasses[$event['tone']] }}" aria-hidden="true">
                                <flux:icon :name="$event['icon']" variant="micro" />
                            </span>
                            <div class="min-w-0 pt-0.5">
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $event['label'] }}</p>
                                @if ($event['detail'])
                                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $event['detail'] }}</p>
                                @endif
                                @if ($event['at'])
                                    <time datetime="{{ $event['at']->toIso8601String() }}" class="text-xs tabular-nums text-zinc-500">
                                        {{ ucfirst($event['at']->translatedFormat('D j M')) }} · {{ ClockTime::format($event['at']) }}
                                    </time>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-card>

            <x-card padding="p-4 sm:p-5" aria-labelledby="note-title" class="order-6">
                <form wire:submit="saveNote" class="space-y-3">
                    <div>
                        <h2 id="note-title" class="flex items-center gap-1.5 text-base font-semibold text-zinc-900 dark:text-white">
                            <flux:icon.lock-closed variant="micro" class="text-zinc-400" />{{ __('Note interne') }}
                        </h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Visible par vous seul.') }}</p>
                    </div>
                    <flux:textarea wire:model="internalNote" rows="3" :aria-label="__('Note interne')" :placeholder="__('Ex. : prévoir un joint de 15 mm, sonner deux fois…')" />
                    <flux:button type="submit" size="sm" class="w-full sm:w-auto">{{ __('Enregistrer la note') }}</flux:button>
                </form>
            </x-card>
        </div>
    </div>

    <flux:modal name="decline" class="w-full md:w-[30rem]">
        <form wire:submit="decline" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Refuser la demande') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Le client reçoit ce message. Modifiez-le si vous voulez.') }}</flux:text>
            </div>
            <flux:textarea wire:model="declineMessage" :label="__('Message envoyé au client')" rows="5" />
            @if ($this->alternativesCount > 0)
                <p class="flex gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                    <flux:icon.users variant="micro" class="mt-0.5 shrink-0 text-zinc-400" />
                    {{ trans_choice('Le client verra aussi :count autre artisan de votre métier dans son secteur.|Le client verra aussi :count autres artisans de votre métier dans son secteur.', $this->alternativesCount, ['count' => $this->alternativesCount]) }}
                </p>
            @endif
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost" class="w-full sm:w-auto">{{ __('Annuler') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="danger" class="w-full sm:w-auto">{{ __('Refuser et prévenir') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
