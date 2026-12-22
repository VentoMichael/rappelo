@php
    $nextSteps = [
        [__(':name lit votre demande', ['name' => $company->name]), $responsePromise],
        [__('Vous recevez une réponse'), __('Par SMS ou par e-mail, avec des propositions de rendez-vous.')],
        [__('Vous choisissez votre créneau'), __('En un clic, puis vous recevez un rappel la veille.')],
    ];
@endphp

<x-layouts::public :title="__('Demande envoyée – :name', ['name' => $company->name])" :embedded="$embedded">
    @unless ($embedded)
        <x-slot:header>
            @include('public.company-header', ['company' => $company])
        </x-slot:header>
    @endunless

    <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs sm:p-8">
        <div class="text-center">
            <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-green-100 text-green-700 ring-8 ring-green-50" aria-hidden="true">
                <flux:icon.check class="size-8" />
            </span>
            <h1 class="mt-5 text-2xl font-semibold tracking-tight text-zinc-900">{{ __('Demande bien envoyée') }}</h1>
            <p class="mt-2 text-zinc-700">{{ __(':name a été prévenu.', ['name' => $company->name]) }}</p>
        </div>

        @if ($lead?->is_urgent)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-center">
                <p class="text-sm text-amber-950">{{ __('Pour une urgence, le plus rapide est d\'appeler directement :') }}</p>
                <a href="tel:{{ $company->phone }}"
                   class="mt-3 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-amber-700 px-5 font-semibold text-white shadow-sm transition hover:bg-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700">
                    <flux:icon.phone variant="mini" />
                    <span>{!! __('Appeler :phone', ['phone' => '<span class="whitespace-nowrap tabular-nums">'.e($company->formattedPhone()).'</span>']) !!}</span>
                </a>
            </div>
        @endif

        <div class="mt-6 border-t border-zinc-100 pt-6">
            <h2 class="text-base font-semibold text-zinc-900">{{ __('Et maintenant ?') }}</h2>
            <ol class="mt-4 space-y-4">
                @foreach ($nextSteps as [$title, $text])
                    <li class="flex gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 tabular-nums" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div class="min-w-0 pt-1">
                            <p class="font-semibold text-zinc-900">{{ $title }}</p>
                            <p class="mt-0.5 text-sm text-zinc-600">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        @if ($lead)
            <a href="{{ $lead->trackingUrl() }}" target="_blank" rel="noopener"
               class="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 font-semibold text-white shadow-sm transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                {{ __('Suivre ma demande') }}
                <flux:icon.arrow-top-right-on-square variant="mini" />
            </a>
        @endif
    </div>
</x-layouts::public>
