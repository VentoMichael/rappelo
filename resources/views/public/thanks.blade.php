<x-layouts::public :title="'Demande envoyée – '.$company->name" :embedded="$embedded">
    <div class="rounded-xl bg-white p-6 text-center shadow-sm">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-green-100 text-2xl text-green-700">✓</div>
        <h1 class="mt-4 text-xl font-bold text-brand-900">Demande bien envoyée</h1>
        <p class="mt-2 text-zinc-700">{{ $company->name }} a été prévenu. {{ $responsePromise }}</p>

        @if ($lead?->is_urgent)
            <a href="tel:{{ $company->phone }}" class="mt-5 inline-flex rounded-lg bg-amber-600 px-5 py-3 font-semibold text-white">
                Urgent ? Appeler maintenant · {{ $company->formattedPhone() }}
            </a>
        @endif

        @if ($lead)
            <p class="mt-5 text-sm">
                <a href="{{ $lead->trackingUrl() }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline">Suivre ma demande</a>
            </p>
        @endif
    </div>
</x-layouts::public>
