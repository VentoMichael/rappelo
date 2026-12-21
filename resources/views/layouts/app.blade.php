<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        @php($company = auth()->user()->company)
        @if ($company?->status === \App\Enums\CompanyStatus::PastDue)
            <flux:callout variant="warning" icon="exclamation-triangle" class="mb-6">
                <flux:callout.heading>{{ __('Votre dernier paiement n\'est pas passé') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ __('Rappelo reste actif jusqu\'au :date. Mettez à jour votre carte pour éviter la suspension.', ['date' => $company->grace_ends_at?->translatedFormat('j F') ?? '—']) }}
                    <flux:callout.link :href="route('app.subscription')" wire:navigate>{{ __('Gérer mon abonnement') }}</flux:callout.link>
                </flux:callout.text>
            </flux:callout>
        @elseif ($company?->status === \App\Enums\CompanyStatus::Trialing && $company->trial_ends_at !== null && $company->trial_ends_at->lte(now()->addDays(7)))
            <flux:callout variant="secondary" icon="sparkles" class="mb-6">
                <flux:callout.text>
                    {{ __('Votre essai gratuit se termine le :date.', ['date' => $company->trial_ends_at->translatedFormat('j F')]) }}
                    <flux:callout.link :href="route('app.subscription')" wire:navigate>{{ __('Choisir l\'abonnement') }}</flux:callout.link>
                </flux:callout.text>
            </flux:callout>
        @endif

        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
