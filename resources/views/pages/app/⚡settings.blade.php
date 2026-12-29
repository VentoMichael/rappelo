<?php

use App\Rules\BelgianVatNumber;
use App\Rules\ValidPhoneNumber;
use App\Rules\WebsiteDomains;
use App\Models\AvailabilityRule;
use App\Models\Company;
use App\Services\Peppol\UblInvoice;
use App\Support\Locales;
use App\Support\PhoneNumber;
use App\Support\TradeTemplates;
use Illuminate\Validation\Rule;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Réglages')] class extends Component {
    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $trade = '';
    public bool $acceptsUrgent = true;
    public bool $notifyViaSms = true;
    public bool $notifyViaMail = true;
    public string $voiceMessage = '';
    public string $missedCallSms = '';
    public string $locale = 'fr';
    public string $vatNumber = '';
    public string $billingAddress = '';
    public string $billingPostcode = '';
    public string $billingCity = '';
    public string $postcodes = '';
    public string $embedDomains = '';

    /** @var array<int, array{open: bool, start: string, end: string}> */
    public array $hours = [];

    /** @var list<array{id: int|null, label: string, duration_minutes: int|string, is_urgent_allowed: bool, questions: string, active: bool}> */
    public array $serviceTypes = [];

    public function mount(): void
    {
        $company = $this->company();

        $this->name = $company->name;
        $this->phone = PhoneNumber::format($company->phone);
        $this->email = $company->email;
        $this->trade = (string) $company->trade;
        $this->acceptsUrgent = $company->accepts_urgent;
        $this->notifyViaSms = $company->notify_via_sms;
        $this->notifyViaMail = $company->notify_via_mail;
        $this->voiceMessage = (string) $company->voice_message;
        $this->missedCallSms = (string) $company->missed_call_sms;
        $this->locale = $company->preferredLocale();
        $this->vatNumber = (string) $company->vat_number;
        $this->billingAddress = (string) $company->billing_address;
        $this->billingPostcode = (string) $company->billing_postcode;
        $this->billingCity = (string) $company->billing_city;
        $this->postcodes = implode(', ', $company->postcodes ?? []);
        $this->embedDomains = implode(', ', $company->allowed_embed_domains ?? []);

        foreach (AvailabilityRule::WEEKDAYS as $weekday => $label) {
            $rule = $company->availabilityRules->firstWhere('weekday', $weekday);
            $this->hours[$weekday] = [
                'open' => $rule !== null,
                'start' => $rule ? substr($rule->start_time, 0, 5) : '08:00',
                'end' => $rule ? substr($rule->end_time, 0, 5) : '17:00',
            ];
        }

        $this->serviceTypes = $company->serviceTypes()->orderBy('id')->get()->map(fn ($serviceType) => [
            'id' => $serviceType->id,
            'label' => $serviceType->label,
            'duration_minutes' => $serviceType->duration_minutes,
            'is_urgent_allowed' => $serviceType->is_urgent_allowed,
            'questions' => implode("\n", $serviceType->triage_questions ?? []),
            'active' => $serviceType->active,
        ])->all();
    }

    public function addServiceType(): void
    {
        $this->serviceTypes[] = ['id' => null, 'label' => '', 'duration_minutes' => 60, 'is_urgent_allowed' => true, 'questions' => '', 'active' => true];
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', new ValidPhoneNumber],
            'email' => ['required', 'email', 'max:190'],
            'trade' => ['nullable', Rule::in(array_keys(TradeTemplates::TRADES))],
            'voiceMessage' => ['nullable', 'string', 'max:500'],
            'locale' => ['required', Rule::in(Locales::codes())],
            'vatNumber' => ['nullable', 'string', 'max:20', new BelgianVatNumber],
            'billingAddress' => ['nullable', 'string', 'max:190'],
            'billingPostcode' => ['nullable', 'string', 'max:10'],
            'billingCity' => ['nullable', 'string', 'max:100'],
            'missedCallSms' => ['nullable', 'string', 'max:300', function (string $attribute, mixed $value, Closure $fail): void {
                if (filled($value) && ! str_contains((string) $value, '{lien}')) {
                    $fail(__('Gardez {lien} dans le message : c\'est le lien vers votre formulaire.'));
                }
            }],
            'postcodes' => ['nullable', 'string', 'max:5000', 'regex:/^[\d,\s]*$/'],
            'embedDomains' => ['nullable', 'string', 'max:500', new WebsiteDomains],
            'hours.*.start' => ['required_if:hours.*.open,true', 'date_format:H:i'],
            'hours.*.end' => ['required_if:hours.*.open,true', 'date_format:H:i'],
            'serviceTypes' => ['array', 'max:50'],
            'serviceTypes.*.label' => ['required', 'string', 'max:80'],
            'serviceTypes.*.duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'serviceTypes.*.questions' => ['nullable', 'string', 'max:1000'],
        ], [
            'postcodes.regex' => __('Indiquez des codes postaux séparés par des virgules.'),
            'serviceTypes.*.label.required' => __('Donnez un nom à chaque type d\'intervention.'),
        ]);

        foreach ($this->hours as $weekday => $day) {
            if ($day['open'] && $day['start'] >= $day['end']) {
                $this->addError("hours.{$weekday}.end", __('L\'heure de fin doit suivre l\'heure de début.'));

                return;
            }
        }

        $company = $this->company();

        DB::transaction(function () use ($company): void {
            $company->update([
                'name' => $this->name,
                'phone' => PhoneNumber::normalize($this->phone),
                'email' => $this->email,
                'trade' => $this->trade ?: null,
                'accepts_urgent' => $this->acceptsUrgent,
                'notify_via_sms' => $this->notifyViaSms,
                'notify_via_mail' => $this->notifyViaMail,
                'voice_message' => filled($this->voiceMessage) ? $this->voiceMessage : null,
                'locale' => $this->locale,
                'vat_number' => filled($this->vatNumber) ? 'BE'.UblInvoice::enterpriseNumber($this->vatNumber) : null,
                'billing_address' => $this->billingAddress ?: null,
                'billing_postcode' => $this->billingPostcode ?: null,
                'billing_city' => $this->billingCity ?: null,
                'missed_call_sms' => filled($this->missedCallSms) && ! in_array(trim($this->missedCallSms), [Company::DEFAULT_MISSED_CALL_SMS, __(Company::DEFAULT_MISSED_CALL_SMS)], true) ? trim($this->missedCallSms) : null,
                'postcodes' => $this->splitList($this->postcodes) ?: null,
                'allowed_embed_domains' => WebsiteDomains::parse($this->embedDomains) ?: null,
            ]);

            $company->availabilityRules()->delete();

            foreach ($this->hours as $weekday => $day) {
                if ($day['open']) {
                    $company->availabilityRules()->create(['weekday' => $weekday, 'start_time' => $day['start'], 'end_time' => $day['end']]);
                }
            }

            foreach ($this->serviceTypes as $index => $data) {
                $attributes = [
                    'label' => $data['label'],
                    'duration_minutes' => (int) $data['duration_minutes'],
                    'is_urgent_allowed' => $data['is_urgent_allowed'],
                    'triage_questions' => array_values(array_filter(array_map('trim', explode("\n", $data['questions'])))) ?: null,
                    'active' => $data['active'],
                ];

                if ($data['id'] === null) {
                    $this->serviceTypes[$index]['id'] = $company->serviceTypes()->create($attributes)->id;
                } else {
                    $company->serviceTypes()->findOrFail($data['id'])->update($attributes);
                }
            }
        });

        $this->dispatch('settings-saved');
        Flux::toast(variant: 'success', text: __('Réglages enregistrés.'));
    }

    private function company(): Company
    {
        return Auth::user()->company;
    }

    /**
     * @return list<string>
     */
    private function splitList(string $value): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', $value)))));
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <x-page-header :title="__('Réglages')" :subtitle="__('Ce que vos clients voient, et comment Rappelo vous prévient.')" />

    <form
        wire:submit="save"
        novalidate
        x-data="{ hasChanges: false }"
        x-on:input.capture="hasChanges = true"
        x-on:change.capture="hasChanges = true"
        x-on:settings-saved.window="hasChanges = false"
        class="space-y-3"
    >
        {{-- Company --}}
        <x-fold-card id="settings-company" icon="building-storefront" :title="__('Votre entreprise')" :subtitle="__('Ces informations apparaissent sur votre formulaire et dans les messages à vos clients.')" class="space-y-5">
            <flux:input wire:model="name" :label="__('Nom affiché aux clients')" required />
            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="phone" type="tel" inputmode="tel" :label="__('Votre GSM')" :description="__('Affiché pour les urgences.')" required />
                <flux:input wire:model="email" type="email" :label="__('E-mail des notifications')" :description="__('Les nouvelles demandes y arrivent.')" required />
            </div>
            <flux:select wire:model="trade" :label="__('Votre métier')" :description="__('Les clients d\'un confrère qui doit refuser peuvent vous être envoyés, et inversement.')">
                @if ($trade === '')
                    <flux:select.option value="">{{ __('Choisir…') }}</flux:select.option>
                @endif
                @foreach (TradeTemplates::options() as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="locale" :label="__('Langue de vos clients')" :description="__('Langue du message vocal, du SMS et du formulaire quand le client n\'en choisit pas une autre.')">
                @foreach (Locales::SUPPORTED as $code => $language)
                    <flux:select.option :value="$code">{{ $language }}</flux:select.option>
                @endforeach
            </flux:select>
        </x-fold-card>

        {{-- Opening hours --}}
        <x-fold-card id="settings-hours" icon="clock" :title="__('Horaires')" :subtitle="__('Ils servent à annoncer au client quand vous répondrez, et à suggérer des créneaux.')">

            <ul class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach (array_keys(\App\Models\AvailabilityRule::WEEKDAYS) as $weekday)
                    @php($dayName = ucfirst(now()->isoWeekday($weekday)->translatedFormat('l')))
                    @php($isOpen = (bool) $hours[$weekday]['open'])
                    <li wire:key="day-{{ $weekday }}" class="py-3 first:pt-0 last:pb-0 sm:flex sm:min-h-14 sm:items-center sm:gap-4">
                        <div class="flex min-h-10 items-center justify-between gap-3 sm:w-44 sm:shrink-0">
                            <span @class(['font-medium', 'text-zinc-900 dark:text-white' => $isOpen, 'text-zinc-500 dark:text-zinc-400' => ! $isOpen])>{{ $dayName }}</span>
                            <flux:switch wire:model.live="hours.{{ $weekday }}.open" :aria-label="__(':day : ouvert', ['day' => $dayName])" />
                        </div>
                        <div class="mt-2 flex-1 sm:mt-0">
                            @if ($isOpen)
                                <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2 sm:max-w-xs">
                                    <flux:input type="time" wire:model="hours.{{ $weekday }}.start" :aria-label="__(':day, début', ['day' => $dayName])" class="tabular-nums" />
                                    <span class="text-sm text-zinc-500" aria-hidden="true">{{ __('à') }}</span>
                                    <flux:input type="time" wire:model="hours.{{ $weekday }}.end" :aria-label="__(':day, fin', ['day' => $dayName])" class="tabular-nums" />
                                </div>
                                <flux:error name="hours.{{ $weekday }}.start" />
                                <flux:error name="hours.{{ $weekday }}.end" />
                            @else
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Fermé') }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-fold-card>

        {{-- Service area --}}
        <x-fold-card id="settings-zone" icon="map-pin" :title="__('Zone d\'intervention')" :subtitle="__('Les demandes hors zone sont signalées. Laissez vide pour ne rien filtrer.')" class="space-y-5">
            <flux:input wire:model="postcodes" inputmode="numeric" :label="__('Codes postaux')" placeholder="4000, 4020, 4100" :description="__('Séparés par des virgules.')" />
        </x-fold-card>

        {{-- Service types --}}
        <x-fold-card id="settings-services" icon="wrench-screwdriver" :title="__('Types d\'intervention')" :subtitle="__('Ce que le client peut choisir sur votre formulaire, et les questions oui/non que vous lui posez pour savoir à quoi vous attendre.')" class="space-y-4">

            <div class="space-y-3">
                @forelse ($serviceTypes as $index => $serviceType)
                    @php($questionCount = count(array_filter(array_map('trim', explode("\n", (string) $serviceType['questions'])))))
                    <div
                        wire:key="service-type-{{ $serviceType['id'] ?? 'new-'.$index }}"
                        x-data="{ open: @js($serviceType['id'] === null) }"
                        x-on:reveal-error="open = true"
                        class="rounded-xl border border-zinc-200 dark:border-zinc-700"
                    >
                        <button
                            type="button"
                            x-on:click="open = ! open"
                            x-bind:aria-expanded="open"
                            aria-controls="service-type-panel-{{ $index }}"
                            class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-start transition hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-brand-600 dark:hover:bg-zinc-800/60"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-zinc-900 dark:text-white" x-text="$wire.serviceTypes[{{ $index }}]?.label || @js(__('Nouveau type d\'intervention'))">{{ $serviceType['label'] ?: __('Nouveau type d\'intervention') }}</span>
                                <span class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    <span class="inline-flex items-center gap-1 tabular-nums"><flux:icon.clock variant="micro" /><span x-text="($wire.serviceTypes[{{ $index }}]?.duration_minutes || '?') + ' min'">{{ $serviceType['duration_minutes'] }} min</span></span>
                                    <span aria-hidden="true">·</span>
                                    <span>{{ trans_choice(':count question|:count questions', $questionCount, ['count' => $questionCount]) }}</span>
                                    <span x-show="$wire.serviceTypes[{{ $index }}]?.is_urgent_allowed" @class(['hidden' => ! $serviceType['is_urgent_allowed']])>
                                        <flux:badge size="sm" color="red" icon="bolt">{{ __('Urgence possible') }}</flux:badge>
                                    </span>
                                    <span x-show="! $wire.serviceTypes[{{ $index }}]?.active" @class(['hidden' => $serviceType['active']])>
                                        <flux:badge size="sm" color="zinc" icon="eye-slash">{{ __('Masqué') }}</flux:badge>
                                    </span>
                                </span>
                            </span>
                            <span class="shrink-0 text-sm font-medium text-brand-700 dark:text-brand-300" x-text="open ? @js(__('Fermer')) : @js(__('Modifier'))">{{ __('Modifier') }}</span>
                        </button>

                        <div id="service-type-panel-{{ $index }}" x-show="open" x-cloak class="space-y-5 border-t border-zinc-100 p-4 dark:border-zinc-800">
                            <div class="grid gap-4 sm:grid-cols-[1fr_9rem]">
                                <flux:input wire:model="serviceTypes.{{ $index }}.label" :label="__('Intitulé')" :placeholder="__('Ex. : Fuite d\'eau')" />
                                <flux:input wire:model="serviceTypes.{{ $index }}.duration_minutes" type="number" inputmode="numeric" min="15" step="15" :label="__('Durée (min)')" />
                            </div>
                            <flux:textarea
                                wire:model="serviceTypes.{{ $index }}.questions"
                                rows="3"
                                :label="__('Questions de tri (une par ligne)')"
                                :description="__('Le client y répond par oui ou non avant d\'envoyer sa demande.')"
                                :placeholder="__('L\'eau coule-t-elle encore ?')"
                            />
                            <div class="flex flex-col gap-4 rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
                                <flux:switch wire:model="serviceTypes.{{ $index }}.active" :label="__('Proposé aux clients')" :description="__('Visible dans votre formulaire.')" />
                                <flux:switch wire:model="serviceTypes.{{ $index }}.is_urgent_allowed" :label="__('Peut être urgent')" :description="__('Le client peut indiquer que c\'est urgent pour ce type d\'intervention.')" />
                                <p x-show="! $wire.acceptsUrgent" x-cloak class="flex items-start gap-1.5 text-xs text-amber-700 dark:text-amber-400">
                                    <flux:icon.information-circle variant="micro" class="mt-px shrink-0" />
                                    {{ __('Vous n\'acceptez pas les urgences (voir plus bas) : ce choix n\'a pas d\'effet pour l\'instant.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="wrench-screwdriver" :title="__('Aucun type d\'intervention')" :description="__('Ajoutez ce que vous faites (fuite, débouchage, chaudière…) pour aider le client à décrire sa demande.')" />
                @endforelse
            </div>

            <flux:button icon="plus" wire:click="addServiceType" x-on:click="hasChanges = true" class="w-full border-dashed!">{{ __('Ajouter un type d\'intervention') }}</flux:button>
        </x-fold-card>

        {{-- Urgencies and notifications --}}
        <x-fold-card id="settings-notify" icon="bell" :title="__('Urgences et notifications')" :subtitle="__('Comment Rappelo vous prévient d\'une nouvelle demande.')" class="space-y-5">
            <flux:switch wire:model="acceptsUrgent" :label="__('J\'accepte les demandes urgentes')" :description="__('Sinon, le formulaire indique clairement que vous ne faites pas d\'urgences.')" />
            <flux:separator variant="subtle" />
            <flux:switch wire:model="notifyViaSms" :label="__('Me prévenir par SMS')" />
            <flux:switch wire:model="notifyViaMail" :label="__('Me prévenir par e-mail')" />
            <flux:separator variant="subtle" />
            <x-push-notifications wire:ignore />
        </x-fold-card>

        {{-- What callers receive --}}
        <x-fold-card id="settings-messages" icon="phone-x-mark" :title="__('Quand vous ne décrochez pas')" :subtitle="__('Le message que l\'appelant entend, puis le SMS qu\'il reçoit avec le lien vers votre formulaire.')" class="space-y-6">

            <flux:textarea wire:model="voiceMessage" rows="3" :label="__('Message vocal')"
                           :placeholder="__('Bonjour, vous êtes bien chez :name. Je suis sur chantier…', ['name' => $name])"
                           :description="__('Le rappel des numéros d\'urgence (112, gaz) est toujours ajouté à la fin.')" />

            <div class="space-y-3">
                <flux:textarea wire:model.live.debounce.400ms="missedCallSms" rows="3" :label="__('SMS envoyé à l\'appelant')"
                               :placeholder="__(App\Models\Company::DEFAULT_MISSED_CALL_SMS)"
                               :description="__('{entreprise} est remplacé par votre nom, {lien} par le lien de votre formulaire. Laissez vide pour garder le texte proposé.')" />
                <div class="rounded-xl bg-zinc-100 p-4 dark:bg-zinc-800">
                    <p class="text-xs font-medium tracking-wide text-zinc-500 uppercase dark:text-zinc-400">{{ __('Aperçu') }}</p>
                    <p class="mt-2 max-w-sm rounded-2xl rounded-bl-md bg-white px-3.5 py-2.5 text-sm text-zinc-800 shadow-xs dark:bg-zinc-700 dark:text-zinc-100">
                        {{ (new App\Models\Company(['name' => $name, 'missed_call_sms' => $missedCallSms]))->missedCallSms(url('/d/…')) }}
                    </p>
                </div>
            </div>
        </x-fold-card>

        {{-- Billing details --}}
        <x-fold-card id="settings-billing" icon="document-text" :title="__('Facturation')" :subtitle="__('Vos factures Rappelo vous sont envoyées par Peppol, comme l\'exige la loi belge. Indiquez votre numéro de TVA.')" class="space-y-5">
            <flux:input wire:model="vatNumber" :label="__('N° de TVA')" placeholder="BE0123456789" />
            <flux:input wire:model="billingAddress" :label="__('Adresse')" />
            <div class="grid gap-5 sm:grid-cols-[10rem_1fr]">
                <flux:input wire:model="billingPostcode" inputmode="numeric" :label="__('Code postal')" />
                <flux:input wire:model="billingCity" :label="__('Localité')" />
            </div>
        </x-fold-card>

        {{-- Website embedding (advanced) --}}
        <x-fold-card id="settings-embed" icon="globe-alt" :title="__('Sites autorisés pour l\'iframe')" :subtitle="__('Seulement si votre formulaire est intégré à votre site. Laissez vide pour autoriser tous les sites.')" class="space-y-5">
            <flux:input wire:model="embedDomains" placeholder="www.plomberie-dupont.be" :aria-label="__('Sites autorisés pour l\'iframe')" />
            <flux:error name="embedDomains" />
        </x-fold-card>

        {{-- Save: at the end of the page, and above the tab bar as soon as something changes --}}
        @if ($errors->isNotEmpty())
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.text>{{ __('Certains champs sont à corriger : ils sont indiqués en rouge plus haut.') }}</flux:callout.text>
            </flux:callout>
        @endif
        <div class="z-20 pt-3" x-bind:class="hasChanges && 'sticky bottom-[calc(4.75rem+env(safe-area-inset-bottom))] lg:bottom-4'">
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end"
                x-bind:class="hasChanges && 'rounded-2xl border border-zinc-200 bg-white p-3 shadow-lg dark:border-zinc-700 dark:bg-zinc-900'"
            >
                <p x-show="hasChanges" x-cloak role="status" class="flex items-center gap-1.5 text-sm font-medium text-amber-800 sm:me-auto sm:ps-2 dark:text-amber-300">
                    <flux:icon.information-circle variant="micro" />{{ __('Modifications non enregistrées') }}
                </p>
                <flux:button type="submit" variant="primary" icon="check" class="h-12! w-full text-base! sm:w-auto sm:px-8!">{{ __('Enregistrer les réglages') }}</flux:button>
            </div>
        </div>
    </form>
</div>
