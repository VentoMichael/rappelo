<?php

use App\Enums\CompanyStatus;
use App\Jobs\SyncCompanyBilling;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Invoice;
use App\Notifications\Billing\SubscriptionCancelled;
use App\Services\Billing\BillingFailed;
use App\Services\Billing\BillingProvider;
use App\Services\Billing\Plan;
use App\Services\Billing\Pricing;
use App\Services\Billing\SubscriptionState;
use App\Services\Billing\SubscriptionStatus;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Abonnement')] class extends Component {
    #[Url(as: 'paiement', except: '')]
    public string $paymentResult = '';

    public function mount(): void
    {
        if ($this->paymentResult === 'ok') {
            SyncCompanyBilling::dispatch($this->company);
        }
    }

    #[Computed]
    public function company(): Company
    {
        return Auth::user()->company;
    }

    #[Computed]
    public function billing(): BillingProvider
    {
        return app(BillingProvider::class);
    }

    #[Computed]
    public function pricing(): Pricing
    {
        return app(Pricing::class);
    }

    /**
     * @return list<Plan>
     */
    #[Computed]
    public function plans(): array
    {
        return $this->pricing->plans();
    }

    #[Computed]
    public function currentPlan(): ?Plan
    {
        $planId = $this->subscription->planId;

        return collect($this->plans)->first(fn (Plan $plan): bool => $plan->id === $planId);
    }

    #[Computed]
    public function subscription(): SubscriptionStatus
    {
        return $this->billing->storedStatus($this->company);
    }

    /**
     * Never while a subscription runs: the artisan would pay twice.
     */
    #[Computed]
    public function canSubscribe(): bool
    {
        return in_array($this->subscription->state, [SubscriptionState::None, SubscriptionState::Ended], true);
    }

    /**
     * @return Collection<int, Invoice>
     */
    #[Computed]
    public function invoices(): Collection
    {
        return $this->company->billingInvoices()->latest('issued_at')->limit(24)->get();
    }

    #[Computed]
    public function smsUsagePercent(): int
    {
        $company = $this->company;

        return $company->sms_quota > 0 ? (int) min(100, round($company->sms_used_this_month / $company->sms_quota * 100)) : 100;
    }

    public function subscribe(string $planId): void
    {
        abort_unless($this->billing->isConfigured(), 404);
        abort_unless($this->canSubscribe, 403);

        $plan = $this->pricing->find($planId);
        abort_if($plan === null, 404);

        $this->company->acceptTerms();

        $this->redirect($this->billing->checkoutUrl(
            $this->company,
            $plan,
            route('app.subscription', ['paiement' => 'ok']),
            route('app.subscription'),
        ));
    }

    public function manage(): void
    {
        abort_unless($this->billing->isConfigured(), 404);

        $this->redirect($this->billing->portalUrl($this->company, route('app.subscription')));
    }

    /**
     * A paid subscription runs until the end of its period. An unpaid one has
     * nothing left to run: it stops at once.
     */
    public function cancel(): void
    {
        $state = $this->subscription->state;
        abort_unless(in_array($state, [SubscriptionState::Active, SubscriptionState::PastDue], true), 403);

        try {
            $state === SubscriptionState::PastDue
                ? $this->billing->cancelNow($this->company)
                : $this->billing->cancel($this->company);
        } catch (BillingFailed $exception) {
            report($exception);
            Flux::toast(variant: 'danger', text: __('La résiliation n\'a pas pu être enregistrée. Réessayez dans quelques minutes.'));

            return;
        }

        AuditLog::record('subscription.cancelled', $this->company);
        unset($this->subscription);
        Flux::modal('cancel-subscription')->close();

        if ($state === SubscriptionState::PastDue) {
            // Closes the account and sends the "subscription ended" e-mail.
            SyncCompanyBilling::dispatch($this->company);
            Flux::toast(variant: 'success', text: __('Abonnement arrêté. Il n\'y aura plus de prélèvement.'));

            return;
        }

        $this->company->notify(new SubscriptionCancelled($this->company));
        Flux::toast(variant: 'success', text: __('Résiliation enregistrée. Tout fonctionne jusqu\'à la fin de la période payée.'));
    }

    public function resume(): void
    {
        abort_unless($this->subscription->state === SubscriptionState::Cancelling, 403);

        $this->billing->resume($this->company);
        AuditLog::record('subscription.resumed', $this->company);

        unset($this->subscription);
        Flux::toast(variant: 'success', text: __('Votre abonnement continue. Merci !'));
    }
}; ?>

@php
    $company = $this->company;
    $statusColor = match ($company->status->getColor()) {
        'success' => 'green',
        'danger' => 'red',
        'warning' => 'amber',
        'info' => 'blue',
        default => 'zinc',
    };
    $smsLeft = max(0, $company->sms_quota - $company->sms_used_this_month);
    $showPlanChoice = $this->billing->isConfigured() && $this->canSubscribe;
    $isUnpaid = $this->subscription->state === SubscriptionState::PastDue;
@endphp

<div class="mx-auto w-full max-w-3xl space-y-6">
    <x-page-header :title="__('Abonnement')" :subtitle="__('Votre formule, vos SMS et vos factures.')" />

    @if ($paymentResult === 'ok')
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.heading>{{ __('Merci, votre paiement est enregistré !') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Votre abonnement s\'active dans quelques instants. Votre facture arrive par e-mail.') }}</flux:callout.text>
        </flux:callout>
    @endif

    @if (! $company->isOperational())
        <flux:callout variant="danger" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('Votre service est en pause') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Plus aucun SMS ni e-mail n\'est envoyé. Votre message vocal et votre formulaire donnent seulement votre numéro.') }}
                @if ($this->billing->isConfigured())
                    {{ __('Réglez votre abonnement ci-dessous pour tout réactiver immédiatement.') }}
                @else
                    {{ __('Contactez-nous pour régler votre abonnement et tout réactiver.') }}
                @endif
            </flux:callout.text>
        </flux:callout>
    @endif

    {{-- Current plan and status --}}
    <x-card aria-labelledby="plan-title" class="space-y-5">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Votre formule') }}</p>
                <h2 id="plan-title" class="mt-0.5 text-xl font-semibold tracking-tight text-zinc-900 dark:text-white">
                    {{ $this->currentPlan ? __('Rappelo :plan', ['plan' => mb_strtolower($this->currentPlan->label())]) : __('Formule Rappelo') }}
                </h2>
                @if ($this->currentPlan)
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Formule :plan : :price HTVA :interval. :quota SMS inclus par mois.', ['plan' => mb_strtolower($this->currentPlan->label()), 'price' => $this->currentPlan->formattedAmount(), 'interval' => $this->currentPlan->perInterval(), 'quota' => $company->sms_quota]) }}</p>
                @else
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Sans engagement, mensuel ou annuel. :quota SMS inclus par mois.', ['quota' => $company->sms_quota]) }}</p>
                @endif
            </div>
            <flux:badge :color="$statusColor" class="shrink-0">{{ $company->status->label() }}</flux:badge>
        </div>

        @if ($company->status === CompanyStatus::Trialing && $company->trial_ends_at)
            <div class="flex items-start gap-3 rounded-xl bg-brand-50 p-3.5 text-sm text-brand-900 dark:bg-brand-950 dark:text-brand-100">
                <flux:icon.gift class="size-5 shrink-0 text-brand-600 dark:text-brand-300" />
                <p>
                    <span class="font-semibold">{{ __('Essai gratuit jusqu\'au :date.', ['date' => $company->trial_ends_at->translatedFormat('j F Y')]) }}</span>
                    @if ($this->subscription->state === SubscriptionState::None)
                        {{ __('Abonnez-vous quand vous voulez : vous ne payez rien avant la fin de l\'essai.') }}
                    @endif
                </p>
            </div>
        @endif

        @if ($this->subscription->onTrial())
            <flux:callout variant="success" icon="gift">
                <flux:callout.text>
                    {{ __('Mois d\'essai gratuit jusqu\'au :date. Premier prélèvement à cette date, résiliable avant sans rien payer.', ['date' => $this->subscription->trialEndsAt->translatedFormat('j F Y')]) }}
                </flux:callout.text>
            </flux:callout>
        @endif

        @if ($this->subscription->state === SubscriptionState::Cancelling)
            <flux:callout variant="warning" icon="calendar">
                <flux:callout.text>
                    {{ __('Résiliation enregistrée : votre abonnement s\'arrête le :date. D\'ici là, tout fonctionne.', ['date' => $this->subscription->endsAt?->translatedFormat('j F Y') ?? '—']) }}
                </flux:callout.text>
            </flux:callout>
        @endif

        @if ($this->billing->isConfigured())
            @if (! $showPlanChoice)
                <div class="flex flex-col gap-2 border-t border-zinc-100 pt-5 sm:flex-row sm:flex-wrap dark:border-zinc-800">
                    @if ($this->subscription->state === SubscriptionState::Cancelling)
                        <flux:button variant="primary" icon="arrow-path" wire:click="resume" class="w-full sm:w-auto">{{ __('Reprendre mon abonnement') }}</flux:button>
                        <flux:button icon="credit-card" wire:click="manage" class="w-full sm:w-auto">{{ __('Moyen de paiement') }}</flux:button>
                    @else
                        <flux:button icon="credit-card" wire:click="manage" class="w-full sm:w-auto">{{ __('Moyen de paiement et coordonnées') }}</flux:button>
                        @if ($isUnpaid || $this->subscription->state === SubscriptionState::Active)
                            <flux:modal.trigger name="cancel-subscription">
                                <flux:button variant="ghost" class="w-full sm:w-auto">{{ __('Résilier') }}</flux:button>
                            </flux:modal.trigger>
                        @endif
                    @endif
                </div>
            @endif
        @else
            <p class="flex items-start gap-2 border-t border-zinc-100 pt-5 text-sm text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
                <flux:icon.chat-bubble-left-ellipsis variant="mini" class="shrink-0 text-zinc-400" />
                {{ __('Pour vous abonner ou résilier, contactez-nous : nous nous occupons de tout.') }}
            </p>
        @endif
    </x-card>

    {{-- Plan choice --}}
    @if ($showPlanChoice)
        <section aria-labelledby="plans-title" class="space-y-3">
            <div class="px-1">
                <x-section-title id="plans-title" :title="__('Choisissez votre formule')" />
                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Les deux formules donnent accès à tout Rappelo. Seul le mode de paiement change.') }}</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($this->plans as $plan)
                    @php($savings = $plan->isYearly() ? $plan->savingsComparedTo($this->pricing->monthly()) : 0)
                    <div wire:key="plan-{{ $plan->id }}" @class([
                        'relative flex flex-col rounded-2xl border bg-white p-5 shadow-xs dark:bg-zinc-900',
                        'border-brand-600 ring-2 ring-brand-600/20' => $plan->isYearly(),
                        'border-zinc-200 dark:border-zinc-800' => ! $plan->isYearly(),
                    ])>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base font-semibold text-zinc-900 dark:text-white">{{ $plan->label() }}</h3>
                            @if ($savings > 0)
                                <flux:badge size="sm" color="green">{{ __(':percent % d\'économie', ['percent' => $savings]) }}</flux:badge>
                            @endif
                        </div>
                        <p class="mt-3 flex items-baseline gap-1.5">
                            <span class="text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums dark:text-white">{{ $plan->formattedAmount() }}</span>
                            <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('HTVA') }} {{ $plan->perInterval() }}</span>
                        </p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                            @if ($plan->isYearly())
                                {{ __('Soit :price par mois, payé en une fois.', ['price' => $plan->formattedMonthlyAmount()]) }}
                            @else
                                {{ __('Sans engagement, résiliable chaque mois.') }}
                            @endif
                        </p>
                        <p class="mt-4 flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                            <flux:icon.check variant="micro" class="text-green-600" />{{ __(':quota SMS inclus par mois', ['quota' => $company->sms_quota]) }}
                        </p>
                        <div class="mt-5 flex-1"></div>
                        <flux:button class="h-12! w-full" :variant="$plan->isYearly() ? 'primary' : 'outline'" icon="credit-card" wire:click="subscribe('{{ $plan->id }}')">
                            {{ $plan->isYearly() ? __('Choisir l\'annuel') : __('Choisir le mensuel') }}
                        </flux:button>
                    </div>
                @endforeach
            </div>
            <p class="flex items-center justify-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                <flux:icon.lock-closed variant="micro" />{{ __('Paiement sécurisé en ligne.') }}
            </p>
            <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">
                {!! __('En choisissant une formule, vous acceptez les :terms.', ['terms' => '<a href="'.route('legal.terms').'" target="_blank" class="font-medium underline underline-offset-2">'.e(__('conditions générales')).'</a>']) !!}
            </p>
        </section>
    @endif

    {{-- SMS usage --}}
    <x-card aria-labelledby="sms-title" class="space-y-3">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 id="sms-title" class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('SMS ce mois-ci') }}</h2>
                <p class="mt-1 flex items-baseline gap-1.5 tabular-nums">
                    <span class="text-3xl font-semibold tracking-tight text-zinc-900 dark:text-white">{{ $company->sms_used_this_month }}</span>
                    <span class="text-base text-zinc-500 dark:text-zinc-400">/ {{ $company->sms_quota }}</span>
                </p>
            </div>
            <p @class([
                'text-sm font-medium',
                'text-red-700 dark:text-red-400' => $this->smsUsagePercent >= 90,
                'text-amber-700 dark:text-amber-400' => $this->smsUsagePercent >= 75 && $this->smsUsagePercent < 90,
                'text-zinc-600 dark:text-zinc-400' => $this->smsUsagePercent < 75,
            ])>{{ trans_choice(':count SMS restant|:count SMS restants', $smsLeft, ['count' => $smsLeft]) }}</p>
        </div>
        <div
            class="h-3 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800"
            role="progressbar"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-valuenow="{{ $this->smsUsagePercent }}"
            aria-labelledby="sms-title"
        >
            <div @class([
                'h-full rounded-full transition-all',
                'bg-red-500' => $this->smsUsagePercent >= 90,
                'bg-amber-500' => $this->smsUsagePercent >= 75 && $this->smsUsagePercent < 90,
                'bg-brand-600' => $this->smsUsagePercent < 75,
            ]) style="width: {{ max($this->smsUsagePercent, $company->sms_used_this_month > 0 ? 2 : 0) }}%"></div>
        </div>
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Quand le quota est atteint, vous êtes prévenu de chaque appel manqué pour rappeler vous-même.') }}</p>
    </x-card>

    {{-- Invoices --}}
    <x-card aria-labelledby="invoices-title" class="space-y-4">
        <div class="flex items-baseline justify-between gap-3">
            <x-section-title id="invoices-title" :title="__('Factures')" />
            @if ($this->invoices->isNotEmpty())
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Montant TVAC') }}</span>
            @endif
        </div>

        @if ($this->invoices->isEmpty())
            <p class="flex items-start gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                <flux:icon.document-text variant="mini" class="shrink-0 text-zinc-400" />
                {{ __('Aucune facture pour l\'instant. Elles apparaîtront ici après chaque paiement.') }}
            </p>
        @else
            <ul class="-mx-4 divide-y divide-zinc-100 border-t border-zinc-100 sm:-mx-6 dark:divide-zinc-800 dark:border-zinc-800">
                @foreach ($this->invoices as $invoice)
                    <li wire:key="invoice-{{ $invoice->id }}" class="flex items-center gap-3 px-4 py-3 sm:px-6">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-zinc-900 tabular-nums dark:text-white">{{ $invoice->number ?? '—' }}</p>
                            <p class="text-sm text-zinc-500 tabular-nums dark:text-zinc-400">{{ $invoice->issued_at?->format('d/m/Y') }}</p>
                        </div>
                        <div class="text-end">
                            <p class="font-semibold text-zinc-900 tabular-nums dark:text-white">{{ $invoice->formattedTotal() }}</p>
                            <flux:badge size="sm" :color="$invoice->status === 'paid' ? 'green' : ($invoice->status === 'open' ? 'amber' : 'zinc')">{{ $invoice->statusLabel() }}</flux:badge>
                        </div>
                        @if ($invoice->pdf_url)
                            <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="$invoice->pdf_url" target="_blank" :aria-label="__('Télécharger la facture :number', ['number' => $invoice->number])">
                                <span class="max-sm:sr-only">PDF</span>
                            </flux:button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    {{-- Data export --}}
    <x-card aria-labelledby="data-title" class="space-y-4">
        <x-section-title id="data-title" :title="__('Vos données')" :subtitle="__('Vos clients et vos demandes vous appartiennent. Exportez-les à tout moment, même après une résiliation.')" />
        <div class="flex flex-col gap-2 sm:flex-row">
            <flux:button icon="arrow-down-tray" :href="route('app.export.customers')" class="w-full sm:w-auto">{{ __('Exporter les clients') }}</flux:button>
            <flux:button icon="arrow-down-tray" :href="route('app.export.leads')" class="w-full sm:w-auto">{{ __('Exporter les demandes') }}</flux:button>
        </div>
    </x-card>

    <flux:modal name="cancel-subscription" class="w-full max-w-md">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Résilier Rappelo ?') }}</flux:heading>
                <flux:text class="mt-2">{{ $isUnpaid
                    ? __('Le dernier paiement a échoué : votre abonnement s\'arrête tout de suite, sans autre prélèvement. Vos données restent exportables pendant :days jours.', ['days' => config('rappelo.cancelled_retention_days')])
                    : __('Votre abonnement s\'arrêtera à la fin de la période déjà payée, sans autre prélèvement. Vos données restent exportables pendant 30 jours après la fin.') }}</flux:text>
            </div>
            <flux:callout variant="warning" icon="phone">
                <flux:callout.text>{{ __('Pensez à désactiver le renvoi d\'appel sur votre GSM : composez ##61#.') }}</flux:callout.text>
            </flux:callout>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button variant="primary" class="w-full sm:w-auto">{{ __('Garder mon abonnement') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="cancel" class="w-full sm:w-auto">{{ __('Résilier') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
