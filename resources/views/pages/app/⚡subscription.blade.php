<?php

use App\Enums\CompanyStatus;
use App\Jobs\SyncCompanyBilling;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Invoice;
use App\Notifications\Billing\SubscriptionCancelled;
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

        $plan = $this->pricing->find($planId);
        abort_if($plan === null, 404);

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

    public function cancel(): void
    {
        abort_unless($this->subscription->state === SubscriptionState::Active, 403);

        $this->billing->cancel($this->company);
        AuditLog::record('subscription.cancelled', $this->company);
        $this->company->notify(new SubscriptionCancelled($this->company));

        unset($this->subscription);
        Flux::modal('cancel-subscription')->close();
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

<div class="mx-auto w-full max-w-3xl space-y-6">
    <flux:heading size="xl" level="1">{{ __('Abonnement') }}</flux:heading>

    @if ($paymentResult === 'ok')
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.heading>{{ __('Merci, votre paiement est enregistré !') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Votre abonnement s\'active dans quelques instants. Votre facture arrive par e-mail.') }}</flux:callout.text>
        </flux:callout>
    @endif

    @if (! $this->company->isOperational())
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

    <flux:card class="space-y-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading size="lg">{{ __('Formule Rappelo') }}</flux:heading>
                @if ($this->currentPlan)
                    <flux:text>{{ __('Formule :plan : :price HTVA :interval. :quota SMS inclus par mois.', ['plan' => mb_strtolower($this->currentPlan->label()), 'price' => $this->currentPlan->formattedAmount(), 'interval' => $this->currentPlan->perInterval(), 'quota' => $this->company->sms_quota]) }}</flux:text>
                @else
                    <flux:text>{{ __('Sans engagement, mensuel ou annuel. :quota SMS inclus par mois.', ['quota' => $this->company->sms_quota]) }}</flux:text>
                @endif
            </div>
            <flux:badge :color="$this->company->status->getColor() === 'success' ? 'green' : ($this->company->status->getColor() === 'danger' ? 'red' : 'zinc')">
                {{ $this->company->status->label() }}
            </flux:badge>
        </div>

        @if ($this->company->status === CompanyStatus::Trialing && $this->company->trial_ends_at)
            <flux:text>
                {{ __('Essai gratuit jusqu\'au :date.', ['date' => $this->company->trial_ends_at->translatedFormat('j F Y')]) }}
                @if ($this->subscription->state === SubscriptionState::None)
                    {{ __('Abonnez-vous quand vous voulez : vous ne payez rien avant la fin de l\'essai.') }}
                @endif
            </flux:text>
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

        @if ($this->billing->isConfigured())
            <div class="flex flex-wrap gap-2 border-t border-zinc-200 pt-5 dark:border-zinc-700">
                @switch($this->subscription->state)
                    @case(SubscriptionState::None)
                    @case(SubscriptionState::Ended)
                        <div class="grid w-full gap-3 sm:grid-cols-2">
                            @foreach ($this->plans as $plan)
                                <div wire:key="plan-{{ $plan->id }}" @class(['flex flex-col rounded-xl border p-4', 'border-brand-600 ring-1 ring-brand-600' => $plan->isYearly(), 'border-zinc-200 dark:border-zinc-700' => ! $plan->isYearly()])>
                                    <div class="flex items-center justify-between gap-2">
                                        <flux:heading>{{ $plan->label() }}</flux:heading>
                                        @if ($plan->isYearly() && $plan->savingsComparedTo($this->pricing->monthly()) > 0)
                                            <flux:badge size="sm" color="green">{{ __(':percent % d\'économie', ['percent' => $plan->savingsComparedTo($this->pricing->monthly())]) }}</flux:badge>
                                        @endif
                                    </div>
                                    <div class="mt-2">
                                        <span class="text-2xl font-bold">{{ $plan->formattedAmount() }}</span>
                                        <span class="text-sm text-zinc-500">{{ __('HTVA') }} {{ $plan->perInterval() }}</span>
                                    </div>
                                    <flux:text class="mt-1 text-sm">
                                        @if ($plan->isYearly())
                                            {{ __('Soit :price par mois, payé en une fois.', ['price' => $plan->formattedMonthlyAmount()]) }}
                                        @else
                                            {{ __('Sans engagement, résiliable chaque mois.') }}
                                        @endif
                                    </flux:text>
                                    <flux:button class="mt-4" :variant="$plan->isYearly() ? 'primary' : 'filled'" icon="credit-card" wire:click="subscribe('{{ $plan->id }}')">
                                        {{ $plan->isYearly() ? __('Choisir l\'annuel') : __('Choisir le mensuel') }}
                                    </flux:button>
                                </div>
                            @endforeach
                        </div>
                        @break
                    @case(SubscriptionState::Cancelling)
                        <flux:button variant="primary" wire:click="resume">{{ __('Reprendre mon abonnement') }}</flux:button>
                        <flux:button icon="credit-card" wire:click="manage">{{ __('Moyen de paiement') }}</flux:button>
                        @break
                    @default
                        <flux:button icon="credit-card" wire:click="manage">{{ __('Moyen de paiement et coordonnées') }}</flux:button>
                        @if ($this->subscription->state === SubscriptionState::Active)
                            <flux:modal.trigger name="cancel-subscription">
                                <flux:button variant="ghost">{{ __('Résilier') }}</flux:button>
                            </flux:modal.trigger>
                        @endif
                @endswitch
            </div>
        @else
            <flux:text class="border-t border-zinc-200 pt-5 text-sm dark:border-zinc-700">
                {{ __('Pour vous abonner ou résilier, contactez-nous : nous nous occupons de tout.') }}
            </flux:text>
        @endif
    </flux:card>

    <flux:card class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">{{ __('Factures') }}</flux:heading>
        </div>

        @if ($this->invoices->isEmpty())
            <flux:text>{{ __('Aucune facture pour l\'instant. Elles apparaîtront ici après chaque paiement.') }}</flux:text>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Date') }}</flux:table.column>
                    <flux:table.column>{{ __('Numéro') }}</flux:table.column>
                    <flux:table.column>{{ __('Montant TVAC') }}</flux:table.column>
                    <flux:table.column>{{ __('Statut') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->invoices as $invoice)
                        <flux:table.row :key="$invoice->id">
                            <flux:table.cell>{{ $invoice->issued_at?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $invoice->number ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $invoice->formattedTotal() }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="$invoice->status === 'paid' ? 'green' : ($invoice->status === 'open' ? 'amber' : 'zinc')">{{ $invoice->statusLabel() }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                @if ($invoice->pdf_url)
                                    <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="$invoice->pdf_url" target="_blank">PDF</flux:button>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading size="lg">{{ __('Vos données') }}</flux:heading>
        <flux:text>{{ __('Vos clients et vos demandes vous appartiennent. Exportez-les à tout moment, même après une résiliation.') }}</flux:text>
        <div class="flex flex-wrap gap-2">
            <flux:button size="sm" icon="arrow-down-tray" :href="route('app.export.customers')">{{ __('Exporter les clients') }}</flux:button>
            <flux:button size="sm" icon="arrow-down-tray" :href="route('app.export.leads')">{{ __('Exporter les demandes') }}</flux:button>
        </div>
    </flux:card>

    <flux:modal name="cancel-subscription" class="max-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Résilier Rappelo ?') }}</flux:heading>
            <flux:text>{{ __('Votre abonnement s\'arrêtera à la fin de la période déjà payée, sans autre prélèvement. Vos données restent exportables pendant 30 jours après la fin.') }}</flux:text>
            <flux:callout variant="warning" icon="phone">
                <flux:callout.text>{{ __('Pensez à désactiver le renvoi d\'appel sur votre GSM : composez ##61#.') }}</flux:callout.text>
            </flux:callout>
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Garder mon abonnement') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="cancel">{{ __('Résilier') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
