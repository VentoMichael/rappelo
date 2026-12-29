@php
    use App\Enums\LeadStatus;
    $openSlots = $lead->slotProposals->filter(fn ($slot) => $slot->chosen_at === null && $slot->starts_at->isFuture());
    [$takenSlots, $freeSlots] = $openSlots->partition(fn ($slot) => $lead->isSlotTaken($slot));

    $status = $lead->status;
    $isAnswered = in_array($status, [LeadStatus::CallingBack, LeadStatus::SlotsProposed, LeadStatus::Confirmed, LeadStatus::Done], true);
    $isBooked = in_array($status, [LeadStatus::Confirmed, LeadStatus::Done], true);
    $isCancelledAfterBooking = $status === LeadStatus::Cancelled && $lead->appointment !== null;

    /** @var list<array{label: string, state: 'done'|'current'|'upcoming'|'stopped'|'skipped'}> $steps */
    $steps = [
        ['label' => __('Demande envoyée'), 'state' => 'done'],
        match (true) {
            $status === LeadStatus::Declined => ['label' => __('Demande refusée'), 'state' => 'stopped'],
            $status === LeadStatus::Cancelled && ! $isCancelledAfterBooking => ['label' => __('Demande annulée'), 'state' => 'stopped'],
            $isAnswered || $isCancelledAfterBooking => ['label' => __('Réponse de l\'artisan'), 'state' => 'done'],
            default => ['label' => __('Réponse de l\'artisan'), 'state' => 'current'],
        },
        match (true) {
            $isCancelledAfterBooking => ['label' => __('Rendez-vous annulé'), 'state' => 'stopped'],
            $isBooked => ['label' => __('Rendez-vous confirmé'), 'state' => 'done'],
            $status === LeadStatus::SlotsProposed => ['label' => __('Rendez-vous'), 'state' => 'current'],
            in_array($status, [LeadStatus::Declined, LeadStatus::Cancelled], true) => ['label' => __('Rendez-vous'), 'state' => 'skipped'],
            default => ['label' => __('Rendez-vous'), 'state' => 'upcoming'],
        },
    ];
    $stateLabels = [
        'done' => __('Terminé'),
        'current' => __('Étape en cours'),
        'upcoming' => __('À venir'),
        'stopped' => __('Arrêtée'),
        'skipped' => __('Sans suite'),
    ];

    $phoneLink = fn (string $class = 'font-semibold text-brand-700 underline underline-offset-2') => '<a class="'.$class.' whitespace-nowrap tabular-nums" href="tel:'.e($company->phone).'">'.e($company->formattedPhone()).'</a>';
    $iconBubble = 'flex size-11 shrink-0 items-center justify-center rounded-full';
    $secondaryButton = 'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-zinc-300 bg-white px-4 font-semibold text-zinc-800 shadow-xs transition hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600';
    $primaryButton = 'inline-flex min-h-14 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 text-lg font-semibold text-white shadow-sm transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 active:scale-[0.99]';
@endphp

<x-layouts::public :title="__('Suivi de votre demande – :name', ['name' => $company->name])">
    <x-slot:header>
        @include('public.company-header', ['company' => $company, 'subtitle' => __('Suivi de votre demande')])
    </x-slot:header>

    <div class="space-y-4">
        @if ($isNew)
            <x-card as="div" padding="p-5 sm:p-6" class="text-center">
                <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-green-100 text-green-700" aria-hidden="true">
                    <flux:icon.check class="size-7" />
                </span>
                <h2 class="mt-4 text-xl font-semibold tracking-tight text-zinc-900">{{ __('Demande bien envoyée') }}</h2>
                <p class="mt-2 text-zinc-700">{{ __(':name a été prévenu.', ['name' => $company->name]) }} {{ $company->responsePromise() }}</p>
                <p class="mt-3 inline-flex items-start gap-1.5 rounded-lg bg-zinc-100 px-3 py-2 text-left text-sm text-zinc-600">
                    <flux:icon.bookmark variant="micro" class="mt-0.5 shrink-0 text-zinc-500" />
                    {{ __('Gardez cette page : elle vous permettra de choisir votre rendez-vous.') }}
                </p>
                @if ($lead->is_urgent)
                    <p class="mt-4 text-sm font-medium text-amber-900">{{ __('Pour une urgence, le plus rapide est d\'appeler directement :') }}</p>
                    <a href="tel:{{ $company->phone }}"
                       class="mt-2 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-amber-700 px-5 font-semibold text-white shadow-sm transition hover:bg-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 sm:w-auto">
                        <flux:icon.phone variant="mini" />
                        <span>{!! __('Appeler :phone', ['phone' => '<span class="whitespace-nowrap tabular-nums">'.e($company->formattedPhone()).'</span>']) !!}</span>
                    </a>
                @endif
            </x-card>
        @endif

        @if ($notice)
            <div class="flex gap-3 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-green-900" role="status">
                <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-green-600" />
                <p>{{ $notice }} {{ $announcesReminder ? __('Vous recevrez un rappel la veille.') : '' }}</p>
            </div>
        @endif

        @if ($error)
            <div class="flex gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert">
                <flux:icon.exclamation-circle variant="mini" class="mt-0.5 shrink-0 text-red-600" />
                <p>{{ $error }}</p>
            </div>
        @endif

        <x-card padding="" class="overflow-hidden" aria-labelledby="status-title">
            {{-- Progress --}}
            <ol class="flex border-b border-zinc-100 bg-zinc-50/60 px-2 pt-5 pb-4 sm:px-4" aria-label="{{ __('Avancement de votre demande') }}">
                @foreach ($steps as $index => $step)
                    @php($nextState = $steps[$index + 1]['state'] ?? null)
                    <li class="relative flex flex-1 flex-col items-center px-1 text-center" @if ($step['state'] === 'current') aria-current="step" @endif>
                        @unless ($loop->last)
                            <span @class([
                                'absolute top-4 left-1/2 h-0.5 w-full -translate-y-1/2',
                                'bg-brand-600' => in_array($nextState, ['done', 'current'], true),
                                'bg-red-200' => $nextState === 'stopped',
                                'bg-zinc-200' => in_array($nextState, ['upcoming', 'skipped'], true),
                            ]) aria-hidden="true"></span>
                        @endunless
                        <span @class([
                            'relative z-10 flex size-8 items-center justify-center rounded-full text-sm font-semibold',
                            'bg-brand-600 text-white' => $step['state'] === 'done',
                            'bg-white text-brand-700 ring-2 ring-brand-600' => $step['state'] === 'current',
                            'bg-white text-zinc-400 ring-2 ring-zinc-200' => $step['state'] === 'upcoming',
                            'bg-red-100 text-red-700 ring-2 ring-red-200' => $step['state'] === 'stopped',
                            'bg-zinc-100 text-zinc-300 ring-2 ring-zinc-200' => $step['state'] === 'skipped',
                        ]) aria-hidden="true">
                            @switch($step['state'])
                                @case('done') <flux:icon.check variant="micro" class="size-4" /> @break
                                @case('stopped') <flux:icon.x-mark variant="micro" class="size-4" /> @break
                                @case('current') <span class="size-2.5 rounded-full bg-brand-600"></span> @break
                                @case('skipped') <flux:icon.minus variant="micro" class="size-4" /> @break
                                @default <span class="tabular-nums">{{ $loop->iteration }}</span>
                            @endswitch
                        </span>
                        <span @class([
                            'mt-2 text-xs leading-snug sm:text-sm',
                            'font-semibold text-zinc-900' => $step['state'] === 'current',
                            'font-medium text-zinc-700' => $step['state'] === 'done',
                            'text-zinc-500' => $step['state'] === 'upcoming',
                            'font-semibold text-red-700' => $step['state'] === 'stopped',
                            'text-zinc-400 line-through' => $step['state'] === 'skipped',
                        ])>
                            {{ $step['label'] }}
                            <span class="sr-only">({{ $stateLabels[$step['state']] }})</span>
                        </span>
                    </li>
                @endforeach
            </ol>

            {{-- Current status --}}
            <div class="p-4 sm:p-6">
                @switch($lead->status)
                    @case(LeadStatus::SlotsProposed)
                        <h2 id="status-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ $freeSlots->isEmpty() ? __('Plus aucun créneau libre') : __('Choisissez votre rendez-vous') }}</h2>
                        @if ($freeSlots->isEmpty())
                            <p class="mt-1 text-zinc-700">{{ $takenSlots->isEmpty() ? __('Les créneaux proposés sont passés.') : __('Les créneaux proposés ont été pris entre-temps.') }} {{ __('Demandez-en d\'autres : :name vous répond par message.', ['name' => $company->name]) }}</p>
                            @if ($takenSlots->isNotEmpty())
                                <ul class="mt-4 space-y-2">
                                    @foreach ($takenSlots as $slot)
                                        <li><x-taken-slot :label="$slot->label()" /></li>
                                    @endforeach
                                </ul>
                            @endif
                            <form method="POST" action="{{ route('tracking.reschedule', $lead->public_token) }}" class="mt-4">
                                <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                                <button type="submit" class="{{ $primaryButton }}">
                                    <flux:icon.arrow-path variant="mini" />
                                    {{ __('Demander d\'autres créneaux') }}
                                </button>
                            </form>
                            <p class="mt-4 text-center text-sm text-zinc-600">{!! __('Pressé ? Appelez le :phone.', ['phone' => $phoneLink('font-medium text-brand-700 underline underline-offset-2')]) !!}</p>
                        @else
                            <p class="mt-1 text-sm text-zinc-600">{{ __('Touchez le créneau qui vous convient, puis confirmez.') }}</p>
                            <form method="POST" action="{{ route('tracking.choose', $lead->public_token) }}" class="mt-4">
                                <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                                <fieldset class="space-y-2">
                                    <legend class="sr-only">{{ __('Choisissez votre rendez-vous') }}</legend>
                                    @foreach ($openSlots as $slot)
                                        @if ($takenSlots->contains($slot))
                                            <x-taken-slot :label="$slot->label()" />
                                            @continue
                                        @endif
                                        <label class="group flex min-h-16 cursor-pointer items-center gap-3 rounded-xl border border-zinc-300 bg-white px-4 py-3 transition hover:border-brand-300 hover:bg-brand-50/40 has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:ring-1 has-checked:ring-brand-600 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600">
                                            <input type="radio" name="slot" value="{{ $slot->id }}" required @checked($slot->is($freeSlots->first())) class="sr-only">
                                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 transition group-has-checked:bg-brand-600 group-has-checked:text-white" aria-hidden="true">
                                                <flux:icon.calendar-days variant="mini" />
                                            </span>
                                            <span class="min-w-0 flex-1 text-base font-semibold text-zinc-900">{{ $slot->label() }}</span>
                                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full border-2 border-zinc-300 transition group-has-checked:border-brand-600 group-has-checked:bg-brand-600" aria-hidden="true">
                                                <flux:icon.check variant="micro" class="size-4 text-white opacity-0 group-has-checked:opacity-100" />
                                            </span>
                                        </label>
                                    @endforeach
                                </fieldset>
                                <button type="submit" class="{{ $primaryButton }} mt-4">
                                    <flux:icon.check variant="mini" />
                                    {{ __('Confirmer ce créneau') }}
                                </button>
                            </form>
                            <p class="mt-4 text-center text-sm text-zinc-600">{!! __('Aucun créneau ne vous convient ? Appelez le :phone.', ['phone' => $phoneLink('font-medium text-brand-700 underline underline-offset-2')]) !!}</p>
                        @endif
                        @break

                    @case(LeadStatus::Confirmed)
                        <h2 id="status-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Rendez-vous confirmé') }}</h2>
                        <div class="mt-3 flex gap-3 rounded-xl border border-green-200 bg-green-50 p-4">
                            <span class="{{ $iconBubble }} bg-white text-green-700 ring-1 ring-green-200" aria-hidden="true">
                                <flux:icon.calendar-days />
                            </span>
                            <div class="min-w-0">
                                <p class="text-xl font-semibold tracking-tight text-zinc-900 sm:text-2xl">{{ $lead->appointment?->label() }}</p>
                                @if ($lead->customer->address)
                                    <p class="mt-1 flex items-start gap-1.5 text-sm text-zinc-700">
                                        <flux:icon.map-pin variant="micro" class="mt-0.5 shrink-0 text-zinc-500" />
                                        {{ $lead->customer->address }}, {{ $lead->customer->postcode }}
                                    </p>
                                @endif
                                @if ($lead->appointment?->customer_confirmed_at)
                                    <p class="mt-2 inline-flex items-center gap-1.5 text-sm font-semibold text-green-800">
                                        <flux:icon.check-circle variant="micro" />
                                        {{ __('Présence confirmée') }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        @if ($lead->hasUpcomingAppointment())
                        @php($asksPresence = $lead->appointment->reminder_sent_at !== null && $lead->appointment->customer_confirmed_at === null)
                        <a href="{{ route('tracking.calendar', $lead->public_token) }}" class="{{ $secondaryButton }} mt-4">
                            <flux:icon.calendar variant="mini" class="text-zinc-500" />
                            {{ __('Ajouter à mon calendrier') }}
                        </a>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @if ($asksPresence)
                                <form method="POST" action="{{ route('tracking.confirm', $lead->public_token) }}">
                                    <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                                    <button type="submit" class="{{ $primaryButton }} min-h-12 text-base">
                                        <flux:icon.hand-thumb-up variant="mini" />
                                        {{ __('Je serai présent') }}
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('tracking.reschedule', $lead->public_token) }}" onsubmit="return confirm(@js(__('Demander un autre créneau ?')))">
                                <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                                <button type="submit" class="{{ $secondaryButton }}">
                                    <flux:icon.arrow-path variant="mini" class="text-zinc-500" />
                                    {{ __('Je dois déplacer') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('tracking.cancel', $lead->public_token) }}" @class(['sm:col-span-2' => $asksPresence]) onsubmit="return confirm(@js(__('Annuler votre rendez-vous ? L\'artisan sera prévenu.')))">
                                <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                                <button type="submit" class="{{ $secondaryButton }} text-red-700">
                                    <flux:icon.x-mark variant="mini" />
                                    {{ __('Annuler le rendez-vous') }}
                                </button>
                            </form>
                        </div>
                        <p class="mt-3 text-sm text-zinc-600">{{ __('Si vous déplacez, :name vous propose de nouveaux créneaux.', ['name' => $company->name]) }}</p>
                        @endif
                        @break

                    @case(LeadStatus::Done)
                        <div class="flex gap-3">
                            <span class="{{ $iconBubble }} bg-green-100 text-green-700" aria-hidden="true"><flux:icon.check-badge /></span>
                            <div>
                                <h2 id="status-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Intervention terminée') }}</h2>
                                <p class="mt-1 text-zinc-700">{{ __('Merci pour votre confiance.') }}</p>
                            </div>
                        </div>
                        @break

                    @case(LeadStatus::Declined)
                        <div class="flex gap-3">
                            <span class="{{ $iconBubble }} bg-zinc-100 text-zinc-600" aria-hidden="true"><flux:icon.chat-bubble-left-ellipsis /></span>
                            <div class="min-w-0">
                                <h2 id="status-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Réponse de :name', ['name' => $company->name]) }}</h2>
                                @if (filled($lead->decline_message))
                                    <p class="mt-2 rounded-xl bg-zinc-50 px-4 py-3 whitespace-pre-line text-zinc-800 ring-1 ring-zinc-200">{{ $lead->decline_message }}</p>
                                @endif
                            </div>
                        </div>
                        @break

                    @case(LeadStatus::Cancelled)
                        <div class="flex gap-3">
                            <span class="{{ $iconBubble }} bg-zinc-100 text-zinc-600" aria-hidden="true"><flux:icon.x-circle /></span>
                            <div>
                                <h2 id="status-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Demande annulée') }}</h2>
                                <p class="mt-1 text-zinc-700">{!! __('Une question ? Appelez :name au :phone.', ['name' => e($company->name), 'phone' => $phoneLink()]) !!}</p>
                            </div>
                        </div>
                        @break

                    @case(LeadStatus::CallingBack)
                        <div class="flex gap-3">
                            <span class="{{ $iconBubble }} bg-brand-50 text-brand-700" aria-hidden="true"><flux:icon.phone-arrow-down-left /></span>
                            <div>
                                <h2 id="status-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __(':name va vous rappeler', ['name' => $company->name]) }}</h2>
                                <p class="mt-1 text-zinc-700">{{ __('Gardez votre téléphone à portée de main.') }}</p>
                            </div>
                        </div>
                        @break

                    @default
                        <div class="flex gap-3">
                            <span class="{{ $iconBubble }} bg-brand-50 text-brand-700" aria-hidden="true"><flux:icon.clock /></span>
                            <div>
                                @if ($isNew)
                                    <h2 id="status-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Et maintenant ?') }}</h2>
                                    <p class="mt-1 text-zinc-700">{{ __(':name vous répond par SMS ou par e-mail. Vous pourrez alors choisir votre rendez-vous ici.', ['name' => $company->name]) }}</p>
                                @else
                                    <h2 id="status-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Demande reçue') }}</h2>
                                    <p class="mt-1 text-zinc-700">{{ __(':name l\'a bien reçue.', ['name' => $company->name]) }} {{ $company->responsePromise() }}</p>
                                @endif
                            </div>
                        </div>
                @endswitch
            </div>
        </x-card>

        @if ($alternatives->isNotEmpty())
            <x-card aria-labelledby="alternatives-title">
                <h2 id="alternatives-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Ces artisans peuvent vous aider') }}</h2>
                <p class="mt-1 text-sm text-zinc-600">{{ __('Même métier, dans votre secteur. Votre demande est déjà remplie : vous la relisez, puis vous l\'envoyez.') }}</p>
                <ul class="mt-4 space-y-2">
                    @foreach ($alternatives as $alternative)
                        <li class="flex items-stretch gap-2">
                            <a href="{{ $alternative->publicUrl(\App\Enums\LeadSource::Referral, ['demande' => $lead->public_token, 'lang' => app()->getLocale()]) }}"
                               class="flex min-h-16 min-w-0 flex-1 items-center gap-3 rounded-xl border border-zinc-300 bg-white px-4 py-3 transition hover:border-brand-300 hover:bg-brand-50/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 font-semibold text-brand-700" aria-hidden="true">{{ Str::upper(Str::substr($alternative->name, 0, 1)) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold text-zinc-900">{{ $alternative->name }}</span>
                                    <span class="block text-sm text-brand-700">{{ __('Envoyer ma demande') }}</span>
                                </span>
                                <flux:icon.chevron-right variant="mini" class="shrink-0 text-zinc-400" />
                            </a>
                            @if ($lead->is_urgent)
                                <a href="tel:{{ $alternative->phone }}" aria-label="{{ __('Appeler :name', ['name' => $alternative->name]) }}"
                                   class="flex w-14 shrink-0 items-center justify-center rounded-xl bg-amber-700 text-white transition hover:bg-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700">
                                    <flux:icon.phone variant="mini" />
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        <x-card class="text-sm" aria-labelledby="request-title">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="request-title" class="text-base font-semibold text-zinc-900">{{ __('Votre demande du :date', ['date' => $lead->created_at->translatedFormat('j F Y')]) }}</h2>
                @if ($lead->is_urgent)
                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700 ring-1 ring-red-200">
                        <flux:icon.bolt variant="micro" class="size-3.5" />
                        {{ __('urgent') }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-zinc-600">{{ $lead->title() }}</p>
            <p class="mt-3 whitespace-pre-line text-zinc-800">{{ $lead->description }}</p>
        </x-card>
    </div>
</x-layouts::public>
