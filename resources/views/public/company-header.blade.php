@php
    $initials = collect(preg_split('/\s+/', trim($company->name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp

<header>
    <div class="flex items-center gap-3 sm:gap-4">
        <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-base font-semibold text-white ring-1 ring-white/20 sm:size-14 sm:text-lg" aria-hidden="true">
            {{ $initials }}
        </div>
        <div class="min-w-0">
            <p class="text-sm font-medium text-brand-100">{{ $subtitle ?? __('Demande d\'intervention') }}</p>
            <h1 class="text-2xl font-semibold tracking-tight text-white sm:text-3xl">{{ $company->name }}</h1>
        </div>
    </div>

    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        @if (filled($promise ?? null))
            <p class="flex items-start gap-2 text-sm text-brand-50">
                <flux:icon.clock variant="mini" class="mt-0.5 shrink-0 text-brand-200" />
                <span>{{ $promise }}</span>
            </p>
        @endif

        <a href="tel:{{ $company->phone }}"
           class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white/10 px-4 text-sm font-semibold text-white ring-1 ring-white/25 transition hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            <flux:icon.phone variant="mini" class="text-brand-100" />
            <span>{{ __('Appeler') }}</span>
            <span class="tabular-nums">{{ $company->formattedPhone() }}</span>
        </a>
    </div>
</header>
