<x-layouts::public :title="__('Demande envoyée – :name', ['name' => $company->name])" :embedded="$embedded">
    <div class="rounded-xl bg-white p-6 text-center shadow-sm">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-green-100 text-2xl text-green-700">✓</div>
        <h1 class="mt-4 text-xl font-bold text-brand-900">{{ __('Demande bien envoyée') }}</h1>
        <p class="mt-2 text-zinc-700">{{ __(':name a été prévenu.', ['name' => $company->name]) }} {{ $responsePromise }}</p>

        @if ($lead?->is_urgent)
            <a href="tel:{{ $company->phone }}" class="mt-5 inline-flex rounded-lg bg-amber-600 px-5 py-3 font-semibold text-white">
                {{ __('Urgent ? Appeler maintenant · :phone', ['phone' => $company->formattedPhone()]) }}
            </a>
        @endif

        @if ($lead)
            <p class="mt-5 text-sm">
                <a href="{{ $lead->trackingUrl() }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline">{{ __('Suivre ma demande') }}</a>
            </p>
        @endif
    </div>
</x-layouts::public>
