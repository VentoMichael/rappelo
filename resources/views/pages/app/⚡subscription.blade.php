<?php

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Abonnement')] class extends Component {
    #[Computed]
    public function company(): Company
    {
        return Auth::user()->company;
    }

    #[Computed]
    public function smsUsagePercent(): int
    {
        $company = $this->company;

        return $company->sms_quota > 0 ? (int) min(100, round($company->sms_used_this_month / $company->sms_quota * 100)) : 100;
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <flux:heading size="xl" level="1">{{ __('Abonnement') }}</flux:heading>

    @if (! $this->company->isOperational())
        <flux:callout variant="danger" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('Votre service est en pause') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Plus aucun SMS ni e-mail n\'est envoyé. Votre message vocal et votre formulaire donnent seulement votre numéro.') }}
                {{ __('Contactez-nous pour régler votre abonnement et tout réactiver.') }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($this->company->status === CompanyStatus::PastDue)
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.text>
                {{ __('Le dernier paiement a échoué. Le service continue jusqu\'au :date.', ['date' => $this->company->grace_ends_at?->translatedFormat('j F')]) }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <flux:card class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading>{{ __('Formule Rappelo') }}</flux:heading>
            <flux:badge>{{ $this->company->status->label() }}</flux:badge>
        </div>
        @if ($this->company->status === CompanyStatus::Trialing && $this->company->trial_ends_at)
            <flux:text>{{ __('Essai gratuit jusqu\'au :date.', ['date' => $this->company->trial_ends_at->translatedFormat('j F Y')]) }}</flux:text>
        @endif

        <div>
            <div class="flex justify-between text-sm">
                <span>{{ __('SMS ce mois-ci') }}</span>
                <span class="font-semibold">{{ $this->company->sms_used_this_month }} / {{ $this->company->sms_quota }}</span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                <div @class(['h-full rounded-full', 'bg-red-500' => $this->smsUsagePercent >= 90, 'bg-brand-600' => $this->smsUsagePercent < 90]) style="width: {{ $this->smsUsagePercent }}%"></div>
            </div>
            <flux:text class="mt-1 text-sm">{{ __('Quand le quota est atteint, vous êtes prévenu de chaque appel manqué pour rappeler vous-même.') }}</flux:text>
        </div>
    </flux:card>

    <flux:card class="space-y-2">
        <flux:heading>{{ __('Factures et paiement') }}</flux:heading>
        <flux:text>{{ __('Le paiement en ligne et vos factures arriveront ici prochainement.') }}</flux:text>
    </flux:card>
</div>
