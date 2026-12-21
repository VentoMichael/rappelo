<header class="mb-5 flex items-center justify-between gap-4">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-brand-600">{{ $subtitle ?? __('Demande d\'intervention') }}</p>
        <h1 class="text-2xl font-bold text-brand-900">{{ $company->name }}</h1>
    </div>
    <a href="tel:{{ $company->phone }}" class="shrink-0 rounded-full border border-brand-100 bg-white px-3 py-2 text-sm font-medium text-brand-700 shadow-sm">
        {{ $company->formattedPhone() }}
    </a>
</header>
