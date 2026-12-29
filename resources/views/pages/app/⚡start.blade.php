<?php

use App\Enums\PhoneCodeResult;
use App\Models\Company;
use App\Models\MessageLog;
use App\Notifications\PhoneCode;
use App\Rules\BelgianMobile;
use App\Services\Sms\SmsManager;
use App\Support\PhoneNumber;
use App\Support\PhoneVerification;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Mise en route')] class extends Component {
    public string $phone = '';
    public string $code = '';

    public function mount(): void
    {
        $this->phone = PhoneNumber::format($this->company->phone);
    }

    #[Computed]
    public function company(): Company
    {
        return Auth::user()->company;
    }

    #[Computed]
    public function isCodePending(): bool
    {
        return app(PhoneVerification::class)->isPending($this->company);
    }

    #[Computed]
    public function callsArrive(): bool
    {
        return $this->company->hasReceivedRealCall();
    }

    /**
     * While SMS are only written down, nobody receives the code: show it, never in production.
     */
    #[Computed]
    public function simulatedCode(): ?string
    {
        if (app()->isProduction() || ! $this->isCodePending || ! app(SmsManager::class)->isSimulated()) {
            return null;
        }

        $body = MessageLog::query()->where('template', PhoneCode::TEMPLATE)->latest('id')->value('body');

        return preg_match('/\d{6}/', (string) $body, $match) === 1 ? $match[0] : null;
    }

    public function sendCode(PhoneVerification $phoneVerification): void
    {
        $this->validate(['phone' => ['required', 'string', 'max:30', new BelgianMobile]]);
        $this->resetErrorBag();
        $this->code = '';

        $phone = PhoneNumber::normalize($this->phone);

        if ($phone !== $this->company->phone) {
            $this->company->update(['phone' => $phone]);
        }

        $result = $phoneVerification->send($this->company);
        unset($this->isCodePending, $this->simulatedCode);

        if ($result !== PhoneCodeResult::Sent) {
            $this->addError('phone', $result->message());

            return;
        }

        Flux::toast(variant: 'success', text: $result->message());
    }

    public function confirmCode(PhoneVerification $phoneVerification): void
    {
        $this->code = (string) preg_replace('/\D/', '', $this->code);
        $this->validate(['code' => ['required', 'digits:6']], ['code.*' => __('Le code compte 6 chiffres.')]);

        if (! $phoneVerification->confirm($this->company, $this->code)) {
            unset($this->isCodePending, $this->simulatedCode);
            $this->addError('code', $this->isCodePending
                ? __('Ce code n\'est pas le bon. Vérifiez le dernier SMS reçu.')
                : __('Ce code n\'est plus valable. Demandez-en un nouveau.'));

            return;
        }

        $this->reset('code');
        Flux::toast(variant: 'success', text: __('Votre GSM est confirmé.'));
    }

    public function acceptTerms(): void
    {
        $this->company->acceptTerms();
        Flux::toast(variant: 'success', text: __('Merci, c\'est enregistré.'));
    }

    public function finish(): void
    {
        $this->company->update(['setup_completed_at' => now()]);
        $this->redirectRoute('app.leads', navigate: true);
    }
}; ?>

@php
    $company = $this->company;
    $isVerified = $company->hasVerifiedPhone();
    $hasNumber = $company->twilio_number !== null;
    $steps = [$isVerified, $hasNumber, $this->callsArrive];
    $doneCount = count(array_filter($steps));
    $waitsForSomething = $isVerified && ! $this->callsArrive;
@endphp

<div class="mx-auto w-full max-w-3xl space-y-6" @if ($waitsForSomething) wire:poll.10s @endif>
    <x-page-header :title="__('Mise en route')" :subtitle="$doneCount === 3 ? __('Tout est prêt : vos appels manqués arrivent dans Rappelo.') : __('Trois étapes, à faire une seule fois.')" />

    <div role="progressbar" aria-valuemin="0" aria-valuemax="3" aria-valuenow="{{ $doneCount }}" aria-label="{{ __('Étapes terminées') }}" class="flex gap-1.5">
        @foreach ($steps as $index => $isDone)
            <span @class(['h-1.5 flex-1 rounded-full transition-colors', 'bg-green-600' => $index < $doneCount, 'bg-zinc-200 dark:bg-zinc-800' => $index >= $doneCount])></span>
        @endforeach
    </div>

    {{-- An artisan installed by an admin never saw the sign-up form. --}}
    @if ($company->terms_accepted_at === null)
        <x-card aria-labelledby="terms-title" class="space-y-4">
            <x-section-title id="terms-title" :title="__('Acceptez les conditions')" :subtitle="__('Rappelo a créé ce compte pour vous. Lisez les conditions, puis confirmez.')" />
            <x-legal-links class="justify-start! text-sm text-zinc-700 dark:text-zinc-300 [&_a]:underline" />
            <flux:button variant="primary" wire:click="acceptTerms" class="h-11! w-full sm:w-auto">{{ __('J\'accepte les conditions générales') }}</flux:button>
        </x-card>
    @endif

    {{-- 1. The phone --}}
    <x-setup-step :number="1" :done="$isVerified" id="step-phone" :title="__('Confirmez votre GSM')" :subtitle="$isVerified ? $company->formattedPhone() : __('Nous vous envoyons un code par SMS. Vos demandes arriveront sur ce numéro.')">
        @unless ($isVerified)
            <form wire:submit="sendCode" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <flux:input wire:model="phone" type="tel" inputmode="tel" autocomplete="tel" :label="__('Votre GSM')" class="sm:flex-1" required />
                <flux:button type="submit" :variant="$this->isCodePending ? 'outline' : 'primary'" class="h-11! w-full sm:w-auto">
                    {{ $this->isCodePending ? __('Renvoyer un code') : __('Recevoir le code') }}
                </flux:button>
            </form>

            @if ($this->isCodePending)
                <form wire:submit="confirmCode" class="mt-5 space-y-3 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <flux:input wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" :label="__('Code reçu par SMS')" placeholder="123456" class="tabular-nums sm:flex-1" required autofocus />
                        <flux:button type="submit" variant="primary" class="h-11! w-full sm:w-auto">{{ __('Confirmer') }}</flux:button>
                    </div>
                    @if ($this->simulatedCode)
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('SMS simulés : le code est :code.', ['code' => $this->simulatedCode]) }}</p>
                    @endif
                </form>
            @endif
        @endunless
    </x-setup-step>

    {{-- 2. The Rappelo number --}}
    <x-setup-step :number="2" :done="$hasNumber" id="step-number" :title="__('Votre numéro Rappelo')" :subtitle="$hasNumber ? PhoneNumber::format($company->twilio_number) : __('Il reçoit les appels auxquels vous ne répondez pas. Vos clients gardent votre numéro habituel.')">
        @if (! $hasNumber)
            @if ($company->verified_phone !== null)
                <flux:callout icon="clock">
                    <flux:callout.heading>{{ __('Votre numéro est en préparation') }}</flux:callout.heading>
                    <flux:callout.text>{{ __('Nous vous écrivons à :email dès qu\'il est actif. En attendant, votre formulaire fonctionne déjà : partagez votre lien.', ['email' => $company->email]) }}</flux:callout.text>
                </flux:callout>
            @else
                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Il s\'active dès que votre GSM est confirmé.') }}</p>
            @endif
        @endif
    </x-setup-step>

    {{-- 3. Call forwarding --}}
    <x-setup-step :number="3" :done="$this->callsArrive" id="step-forwarding" :title="__('Renvoyez vos appels manqués')" :subtitle="$this->callsArrive ? __('Un premier appel est bien arrivé.') : __('Un code à composer sur votre GSM, puis un appel pour vérifier.')">
        @if ($hasNumber && ! $this->callsArrive)
            <ol class="space-y-4 text-sm text-zinc-700 dark:text-zinc-300">
                <li>
                    <p>{{ __('Composez ce code sur votre GSM, comme un numéro, puis appuyez sur la touche d\'appel :') }}</p>
                    <div class="mt-2 flex items-center gap-2 rounded-xl bg-zinc-100 p-2 ps-4 dark:bg-zinc-800"
                         x-data="{ copied: false, async copy() { try { await navigator.clipboard.writeText(@js($company->forwardingCode())); this.copied = true; setTimeout(() => this.copied = false, 2000) } catch (error) {} } }">
                        <p class="min-w-0 flex-1 font-mono text-lg font-semibold break-all text-zinc-900 select-all sm:text-xl dark:text-white">{{ $company->forwardingCode() }}</p>
                        <flux:button x-on:click="copy" :aria-label="__('Copier le code')">
                            <span x-show="! copied">{{ __('Copier') }}</span>
                            <span x-show="copied" x-cloak class="text-green-700 dark:text-green-400">{{ __('Copié !') }}</span>
                        </flux:button>
                    </div>
                </li>
                <li>{{ __('Appelez votre GSM depuis un autre téléphone et laissez sonner sans répondre.') }}</li>
                <li class="flex items-center gap-2 font-medium text-zinc-900 dark:text-white" role="status">
                    <flux:icon.arrow-path variant="micro" class="shrink-0 animate-spin text-brand-600 motion-reduce:animate-none dark:text-brand-300" />
                    {{ __('Cette page se met à jour dès que l\'appel arrive.') }}
                </li>
            </ol>
            <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Rien n\'arrive ? Vérifiez auprès de votre opérateur que le renvoi d\'appel est inclus. Pour l\'arrêter : ##61#.') }}</p>
        @elseif (! $hasNumber)
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Le code apparaît ici avec votre numéro Rappelo.') }}</p>
        @endif
    </x-setup-step>

    <div class="flex flex-col gap-2 sm:flex-row">
        @if ($company->setup_completed_at === null)
            <flux:button :variant="$doneCount === 3 ? 'primary' : 'outline'" wire:click="finish" class="h-12! w-full sm:w-auto">
                {{ $doneCount === 3 ? __('Terminer') : __('Finir plus tard et masquer cette page') }}
            </flux:button>
        @endif
        <flux:button icon="qr-code" :href="route('app.integration')" wire:navigate class="h-12! w-full sm:w-auto">{{ __('Partager mon lien') }}</flux:button>
    </div>
</div>
