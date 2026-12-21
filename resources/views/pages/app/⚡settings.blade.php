<?php

use App\Models\AvailabilityRule;
use App\Models\Company;
use App\Services\Peppol\UblInvoice;
use App\Support\Locales;
use App\Support\PhoneNumber;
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
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumber::normalize((string) $value) === null) {
                    $fail(__('Ce numéro ne semble pas valide.'));
                }
            }],
            'email' => ['required', 'email', 'max:190'],
            'voiceMessage' => ['nullable', 'string', 'max:500'],
            'locale' => ['required', Rule::in(Locales::codes())],
            'vatNumber' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, Closure $fail): void {
                if (filled($value) && UblInvoice::enterpriseNumber((string) $value) === null) {
                    $fail(__('Numéro de TVA belge invalide (BE0123456789).'));
                }
            }],
            'billingAddress' => ['nullable', 'string', 'max:190'],
            'billingPostcode' => ['nullable', 'string', 'max:10'],
            'billingCity' => ['nullable', 'string', 'max:100'],
            'missedCallSms' => ['nullable', 'string', 'max:300', function (string $attribute, mixed $value, Closure $fail): void {
                if (filled($value) && ! str_contains((string) $value, '{lien}')) {
                    $fail(__('Gardez {lien} dans le message : c\'est le lien vers votre formulaire.'));
                }
            }],
            'postcodes' => ['nullable', 'string', 'regex:/^[\d,\s]*$/'],
            'embedDomains' => ['nullable', 'string', 'max:500'],
            'hours.*.start' => ['required_if:hours.*.open,true', 'date_format:H:i'],
            'hours.*.end' => ['required_if:hours.*.open,true', 'date_format:H:i'],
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
                'allowed_embed_domains' => array_map(
                    fn (string $domain) => preg_replace('#^https?://|/.*$#', '', $domain),
                    $this->splitList($this->embedDomains),
                ) ?: null,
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

<div class="mx-auto w-full max-w-3xl">
    <flux:heading size="xl" level="1">{{ __('Réglages') }}</flux:heading>

    <form wire:submit="save" class="mt-6 space-y-6">
        <flux:card class="space-y-4">
            <flux:heading>{{ __('Votre entreprise') }}</flux:heading>
            <flux:input wire:model="name" :label="__('Nom affiché aux clients')" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="phone" type="tel" :label="__('Votre GSM')" :description="__('Affiché pour les urgences.')" required />
                <flux:input wire:model="email" type="email" :label="__('E-mail des notifications')" required />
            </div>
            <flux:select wire:model="locale" :label="__('Langue de vos clients')" :description="__('Langue du message vocal, du SMS et du formulaire quand le client n\'en choisit pas une autre.')">
                @foreach (Locales::SUPPORTED as $code => $language)
                    <flux:select.option :value="$code">{{ $language }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading>{{ __('Facturation') }}</flux:heading>
            <flux:text>{{ __('Vos factures Rappelo vous sont envoyées par Peppol, comme l\'exige la loi belge. Indiquez votre numéro de TVA.') }}</flux:text>
            <flux:input wire:model="vatNumber" :label="__('N° de TVA')" placeholder="BE0123456789" />
            <flux:input wire:model="billingAddress" :label="__('Adresse')" />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="billingPostcode" :label="__('Code postal')" />
                <flux:input wire:model="billingCity" :label="__('Localité')" />
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading>{{ __('Urgences et notifications') }}</flux:heading>
            <flux:switch wire:model="acceptsUrgent" :label="__('J\'accepte les demandes urgentes')" :description="__('Sinon, le formulaire indique clairement que vous ne faites pas d\'urgences.')" />
            <flux:switch wire:model="notifyViaSms" :label="__('Me prévenir par SMS')" />
            <flux:switch wire:model="notifyViaMail" :label="__('Me prévenir par e-mail')" />
        </flux:card>

        <flux:card class="space-y-4">
            <div>
                <flux:heading>{{ __('Horaires') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Ils servent à annoncer au client quand vous répondrez, et à suggérer des créneaux.') }}</flux:text>
            </div>
            @foreach (array_keys(\App\Models\AvailabilityRule::WEEKDAYS) as $weekday)
                <div wire:key="day-{{ $weekday }}" class="grid grid-cols-[7rem_1fr_1fr] items-center gap-3">
                    <flux:checkbox wire:model.live="hours.{{ $weekday }}.open" :label="ucfirst(now()->isoWeekday($weekday)->translatedFormat('l'))" />
                    @if ($hours[$weekday]['open'])
                        <flux:input type="time" wire:model="hours.{{ $weekday }}.start" size="sm" :aria-label="__('Début')" />
                        <flux:input type="time" wire:model="hours.{{ $weekday }}.end" size="sm" :aria-label="__('Fin')" />
                    @else
                        <flux:text class="col-span-2">{{ __('Fermé') }}</flux:text>
                    @endif
                </div>
                <flux:error name="hours.{{ $weekday }}.end" />
            @endforeach
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading>{{ __('Zone d\'intervention') }}</flux:heading>
            <flux:input wire:model="postcodes" :label="__('Codes postaux')" placeholder="4000, 4020, 4100" :description="__('Les demandes hors zone sont signalées. Laissez vide pour ne rien filtrer.')" />
        </flux:card>

        <flux:card class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <flux:heading>{{ __('Types d\'intervention et questions de tri') }}</flux:heading>
                <flux:button size="sm" icon="plus" wire:click="addServiceType">{{ __('Ajouter') }}</flux:button>
            </div>
            @foreach ($serviceTypes as $index => $serviceType)
                <div wire:key="service-type-{{ $serviceType['id'] ?? 'new-'.$index }}" class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    <div class="grid gap-3 sm:grid-cols-[1fr_8rem]">
                        <flux:input wire:model="serviceTypes.{{ $index }}.label" :label="__('Intitulé')" />
                        <flux:input wire:model="serviceTypes.{{ $index }}.duration_minutes" type="number" min="15" step="15" :label="__('Durée (min)')" />
                    </div>
                    <flux:textarea wire:model="serviceTypes.{{ $index }}.questions" rows="2" :label="__('Questions de tri (une par ligne)')" :placeholder="__('L\'eau coule-t-elle encore ?')" />
                    <div class="flex flex-wrap gap-6">
                        <flux:checkbox wire:model="serviceTypes.{{ $index }}.is_urgent_allowed" :label="__('Peut être urgent')" />
                        <flux:checkbox wire:model="serviceTypes.{{ $index }}.active" :label="__('Proposé aux clients')" />
                    </div>
                </div>
            @endforeach
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading>{{ __('Message vocal') }}</flux:heading>
            <flux:textarea wire:model="voiceMessage" rows="3" :label="__('Ce que l\'appelant entend quand vous ne décrochez pas')"
                           :placeholder="__('Bonjour, vous êtes bien chez :name. Je suis sur chantier…', ['name' => $name])"
                           :description="__('Le rappel des numéros d\'urgence (112, gaz) est toujours ajouté à la fin.')" />
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading>{{ __('SMS envoyé à l\'appelant') }}</flux:heading>
            <flux:textarea wire:model.live.debounce.400ms="missedCallSms" rows="3" :label="__('Votre texte')"
                           :placeholder="__(App\Models\Company::DEFAULT_MISSED_CALL_SMS)"
                           :description="__('{entreprise} est remplacé par votre nom, {lien} par le lien de votre formulaire. Laissez vide pour garder le texte proposé.')" />
            <div class="rounded-lg bg-zinc-100 p-3 text-sm dark:bg-zinc-700">
                <div class="mb-1 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('Aperçu') }}</div>
                {{ (new App\Models\Company(['name' => $name, 'missed_call_sms' => $missedCallSms]))->missedCallSms(url('/d/…')) }}
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading>{{ __('Sites autorisés pour l\'iframe') }}</flux:heading>
            <flux:input wire:model="embedDomains" placeholder="www.plomberie-dupont.be" :description="__('Laissez vide pour autoriser tous les sites.')" />
        </flux:card>

        <div class="sticky bottom-4">
            <flux:button type="submit" variant="primary" class="w-full">{{ __('Enregistrer') }}</flux:button>
        </div>
    </form>
</div>
