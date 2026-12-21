@php
    use App\Enums\LeadStatus;
    $openSlots = $lead->slotProposals->filter(fn ($slot) => $slot->chosen_at === null && $slot->starts_at->isFuture());
@endphp

<x-layouts::public :title="__('Suivi de votre demande – :name', ['name' => $company->name])">
    @include('public.company-header', ['company' => $company, 'subtitle' => __('Suivi de votre demande')])

    @if ($isNew)
        <div class="mb-5 rounded-xl bg-white p-6 text-center shadow-sm">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-green-100 text-2xl text-green-700">✓</div>
            <h2 class="mt-3 text-xl font-bold text-brand-900">{{ __('Demande bien envoyée') }}</h2>
            <p class="mt-1 text-zinc-700">{{ __(':name a été prévenu.', ['name' => $company->name]) }} {{ $company->responsePromise() }}</p>
            <p class="mt-1 text-sm text-zinc-500">{{ __('Gardez cette page : elle vous permettra de choisir votre rendez-vous.') }}</p>
            @if ($lead->is_urgent)
                <a href="tel:{{ $company->phone }}" class="mt-4 inline-flex rounded-lg bg-amber-600 px-5 py-3 font-semibold text-white">
                    {{ __('Urgent ? Appeler maintenant · :phone', ['phone' => $company->formattedPhone()]) }}
                </a>
            @endif
        </div>
    @endif

    @if ($notice)
        <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-900" role="status">{{ $notice }}</div>
    @endif

    @if ($error)
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert">{{ $error }}</div>
    @endif

    <section class="rounded-xl bg-white p-5 shadow-sm">
        @switch($lead->status)
            @case(LeadStatus::SlotsProposed)
                <h2 class="text-lg font-semibold text-brand-900">{{ __('Choisissez votre rendez-vous') }}</h2>
                @if ($openSlots->isEmpty())
                    <p class="mt-2 text-zinc-700">{!! __('Les créneaux proposés sont passés. Appelez :name au :phone.', ['name' => e($company->name), 'phone' => '<a class="font-semibold text-brand-700" href="tel:'.e($company->phone).'">'.e($company->formattedPhone()).'</a>']) !!}</p>
                @else
                    <form method="POST" action="{{ route('tracking.choose', $lead->public_token) }}" class="mt-3 space-y-2">
                        <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                        @foreach ($openSlots as $slot)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-300 px-4 py-3 has-checked:border-brand-600 has-checked:bg-brand-50">
                                <input type="radio" name="slot" value="{{ $slot->id }}" required @checked($loop->first) class="size-4 accent-brand-600">
                                <span class="font-medium">{{ $slot->label() }}</span>
                            </label>
                        @endforeach
                        <button type="submit" class="mt-2 w-full rounded-lg bg-brand-600 px-5 py-3 text-lg font-semibold text-white">{{ __('Confirmer ce créneau') }}</button>
                    </form>
                    <p class="mt-3 text-sm text-zinc-600">{!! __('Aucun créneau ne vous convient ? Appelez le :phone.', ['phone' => '<a class="font-medium text-brand-700" href="tel:'.e($company->phone).'">'.e($company->formattedPhone()).'</a>']) !!}</p>
                @endif
                @break

            @case(LeadStatus::Confirmed)
                <h2 class="text-lg font-semibold text-brand-900">{{ __('Rendez-vous confirmé') }}</h2>
                <p class="mt-2 text-2xl font-bold">{{ $lead->appointment?->label() }}</p>
                @if ($lead->customer->address)
                    <p class="text-zinc-600">{{ $lead->customer->address }}, {{ $lead->customer->postcode }}</p>
                @endif
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <form method="POST" action="{{ route('tracking.confirm', $lead->public_token) }}">
                        <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                        <button type="submit" class="w-full rounded-lg bg-brand-600 px-4 py-3 font-semibold text-white">{{ __('Je serai présent') }}</button>
                    </form>
                    <form method="POST" action="{{ route('tracking.reschedule', $lead->public_token) }}" onsubmit="return confirm(@js(__('Demander un autre créneau ?')))">
                        <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                        <button type="submit" class="w-full rounded-lg border border-zinc-300 bg-white px-4 py-3 font-semibold text-zinc-800">{{ __('Je dois déplacer') }}</button>
                    </form>
                </div>
                @break

            @case(LeadStatus::Done)
                <h2 class="text-lg font-semibold text-brand-900">{{ __('Intervention terminée') }}</h2>
                <p class="mt-2 text-zinc-700">{{ __('Merci pour votre confiance.') }}</p>
                @break

            @case(LeadStatus::Declined)
                <h2 class="text-lg font-semibold text-brand-900">{{ __('Réponse de :name', ['name' => $company->name]) }}</h2>
                <p class="mt-2 text-zinc-700">{{ $lead->decline_message }}</p>
                @break

            @case(LeadStatus::Cancelled)
                <h2 class="text-lg font-semibold text-brand-900">{{ __('Demande annulée') }}</h2>
                @break

            @case(LeadStatus::CallingBack)
                <h2 class="text-lg font-semibold text-brand-900">{{ __(':name va vous rappeler', ['name' => $company->name]) }}</h2>
                <p class="mt-2 text-zinc-700">{{ __('Gardez votre téléphone à portée de main.') }}</p>
                @break

            @default
                <h2 class="text-lg font-semibold text-brand-900">{{ __('Demande reçue') }}</h2>
                <p class="mt-2 text-zinc-700">{{ __(':name l\'a bien reçue.', ['name' => $company->name]) }} {{ $company->responsePromise() }}</p>
        @endswitch
    </section>

    <section class="mt-5 rounded-xl bg-white p-5 text-sm shadow-sm">
        <h2 class="font-semibold text-zinc-800">{{ __('Votre demande du :date', ['date' => $lead->created_at->translatedFormat('j F Y')]) }}</h2>
        <p class="mt-1 text-zinc-600">{{ $lead->title() }}@if ($lead->is_urgent) · <span class="font-semibold text-amber-700">{{ __('urgent') }}</span>@endif</p>
        <p class="mt-2 whitespace-pre-line text-zinc-700">{{ $lead->description }}</p>
    </section>
</x-layouts::public>
