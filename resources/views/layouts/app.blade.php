<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="pb-28 lg:pb-10">
        @if (session()->has('impersonator_id'))
            <div class="-mx-6 -mt-6 mb-6 flex flex-wrap items-center justify-center gap-x-3 gap-y-2 bg-amber-400 px-4 py-2 text-sm font-medium text-amber-950 lg:sticky lg:top-0 lg:z-20 lg:-mx-8 lg:-mt-8 lg:mb-8">
                <span>{{ __('Vous êtes connecté en tant que :name.', ['name' => auth()->user()->name]) }}</span>
                <form method="POST" action="{{ route('impersonation.stop') }}">
                    @csrf
                    <button type="submit" class="rounded-md bg-amber-950 px-3 py-1.5 text-white hover:bg-amber-900">{{ __('Revenir à l\'admin') }}</button>
                </form>
            </div>
        @endif

        @php($company = auth()->user()->company)
        @if ($company?->status === \App\Enums\CompanyStatus::PastDue)
            @php($hasSubscribed = $company->subscription(\App\Services\Billing\StripeBillingProvider::SUBSCRIPTION) !== null)
            <flux:callout variant="warning" icon="exclamation-triangle" class="mx-auto mb-6 max-w-4xl">
                <flux:callout.heading>{{ $hasSubscribed ? __('Votre dernier paiement n\'est pas passé') : __('Votre essai gratuit est terminé') }}</flux:callout.heading>
                <flux:callout.text>
                    @php($graceEnd = ['date' => $company->grace_ends_at?->translatedFormat('j F') ?? '—'])
                    {{ $hasSubscribed ? __('Rappelo reste actif jusqu\'au :date. Mettez à jour votre carte pour éviter la suspension.', $graceEnd) : __('Rappelo reste actif jusqu\'au :date. Choisissez votre abonnement pour continuer après cette date.', $graceEnd) }}
                    <flux:callout.link :href="route('app.subscription')" wire:navigate>{{ $hasSubscribed ? __('Gérer mon abonnement') : __('Choisir l\'abonnement') }}</flux:callout.link>
                </flux:callout.text>
            </flux:callout>
        @elseif ($company?->status === \App\Enums\CompanyStatus::Trialing && $company->trial_ends_at !== null && $company->trial_ends_at->lte(now()->addDays(7)))
            <flux:callout variant="secondary" icon="sparkles" class="mx-auto mb-6 max-w-4xl">
                <flux:callout.text>
                    {{ __('Votre essai gratuit se termine le :date.', ['date' => $company->trial_ends_at->translatedFormat('j F')]) }}
                    <flux:callout.link :href="route('app.subscription')" wire:navigate>{{ __('Choisir l\'abonnement') }}</flux:callout.link>
                </flux:callout.text>
            </flux:callout>
        @endif

        @if ($company?->isOperational() && ! request()->routeIs('app.start') && ! $company->hasVerifiedPhone() && ($company->verified_phone === null || \App\Support\PhoneNumber::isBelgianMobile($company->phone)))
            <flux:callout variant="warning" icon="device-phone-mobile" class="mx-auto mb-6 max-w-4xl">
                <flux:callout.heading>{{ $company->verified_phone === null ? __('Confirmez votre GSM pour activer les SMS') : __('Confirmez votre nouveau GSM') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ $company->verified_phone === null ? __('En attendant, vos clients ne reçoivent aucun SMS et vos demandes arrivent par e-mail.') : __('En attendant, vos demandes arrivent par e-mail, pas par SMS.') }}
                    <flux:callout.link :href="route('app.start')" wire:navigate>{{ __('Recevoir le code') }}</flux:callout.link>
                </flux:callout.text>
            </flux:callout>
        @endif

        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
