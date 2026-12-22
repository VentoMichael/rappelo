<?php

use App\Actions\Leads\AddAppointment;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceType;
use App\Rules\ValidPhoneNumber;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Nouveau rendez-vous')] class extends Component {
    /**
     * The missed call this appointment answers, when opened from the call list.
     */
    #[Locked]
    public ?int $callId = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $postcode = '';

    public string $description = '';

    public ?int $serviceTypeId = null;

    public string $startsAt = '';

    /**
     * Opened from a missed call (?appel=) or from a client's page (?client=).
     */
    public function mount(): void
    {
        if (request()->filled('appel')) {
            $call = Call::query()->whereNull('lead_id')->findOrFail(request()->integer('appel'));

            $this->callId = $call->id;
            $this->phone = (string) $call->from_number;
        }

        $customer = match (true) {
            request()->filled('client') => Customer::query()->findOrFail(request()->integer('client')),
            $this->phone !== '' => Customer::query()->where('phone', $this->phone)->first(),
            default => null,
        };

        if ($customer !== null) {
            $this->name = $customer->name;
            $this->phone = (string) $customer->phone;
            $this->email = (string) $customer->email;
            $this->address = (string) $customer->address;
            $this->postcode = (string) $customer->postcode;
        }

        if ($this->phone !== '') {
            $this->phone = PhoneNumber::format($this->phone);
        }
    }

    #[Computed]
    public function company(): Company
    {
        return Auth::user()->company;
    }

    /**
     * @return Collection<int, ServiceType>
     */
    #[Computed]
    public function serviceTypes(): Collection
    {
        return $this->company->serviceTypes()->where('active', true)->orderBy('label')->get();
    }

    /**
     * @return list<CarbonImmutable>
     */
    #[Computed]
    public function suggestions(): array
    {
        return $this->company->suggestedSlots($this->serviceTypes->find($this->serviceTypeId)->duration_minutes ?? 60);
    }

    public function save(AddAppointment $addAppointment): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', new ValidPhoneNumber],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:190'],
            'postcode' => ['nullable', 'regex:/^\d{4}$/'],
            'description' => ['nullable', 'string', 'max:3000'],
            'serviceTypeId' => ['nullable', 'integer', Rule::in($this->serviceTypes->pluck('id'))],
            'startsAt' => ['required', 'date', 'after:now'],
        ], [
            'name.required' => __('Indiquez le nom du client.'),
            'phone.required_without' => __('Indiquez un téléphone ou un e-mail.'),
            'email.email' => __('Cette adresse e-mail ne semble pas valide.'),
            'postcode.regex' => __('Le code postal doit contenir 4 chiffres.'),
            'startsAt.required' => __('Choisissez une date et une heure.'),
            'startsAt.after' => __('Le rendez-vous doit être dans le futur.'),
        ]);

        $appointment = $addAppointment->handle(
            $this->company,
            [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'address' => $data['address'],
                'postcode' => $data['postcode'],
                'description' => $data['description'],
                'service_type_id' => $data['serviceTypeId'],
            ],
            CarbonImmutable::parse($data['startsAt']),
            $this->callId === null ? null : Call::query()->whereNull('lead_id')->find($this->callId),
        );

        $appointment->lead->customer->canBeReached()
            ? Flux::toast(variant: 'success', text: __('Rendez-vous fixé, le client reçoit la confirmation.'))
            : Flux::toast(variant: 'warning', text: __('Rendez-vous fixé, mais Rappelo ne peut pas écrire à ce client.'));

        $this->redirectRoute('app.agenda', navigate: true);
    }
}; ?>

<div class="mx-auto w-full max-w-2xl space-y-6">
    <x-page-header
        :title="__('Nouveau rendez-vous')"
        :subtitle="__('Vous êtes d\'accord avec le client, par téléphone par exemple : notez-le ici, il reçoit la confirmation.')"
        :back="route('app.agenda')"
        :back-label="__('Agenda')"
    />

    <form wire:submit="save" class="space-y-6">
        <x-card aria-labelledby="customer-title" class="space-y-4">
            <x-section-title id="customer-title" :title="__('Le client')" />
            <flux:input wire:model="name" :label="__('Nom')" maxlength="120" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input type="tel" wire:model="phone" :label="__('Téléphone')" placeholder="0470 12 34 56" />
                <flux:input type="email" wire:model="email" :label="__('E-mail (facultatif)')" maxlength="190" />
            </div>
            <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_8rem]">
                <flux:input wire:model="address" :label="__('Adresse (facultatif)')" maxlength="190" />
                <flux:input wire:model="postcode" :label="__('Code postal')" inputmode="numeric" maxlength="4" />
            </div>
        </x-card>

        <x-card aria-labelledby="time-title" class="space-y-4">
            <x-section-title id="time-title" :title="__('Le rendez-vous')" />
            @if ($this->serviceTypes->isNotEmpty())
                <flux:select wire:model.live="serviceTypeId" :label="__('Type d\'intervention')" :description="__('Il fixe la durée du rendez-vous.')">
                    <flux:select.option value="">{{ __('Autre (1 heure)') }}</flux:select.option>
                    @foreach ($this->serviceTypes as $serviceType)
                        <flux:select.option wire:key="service-type-{{ $serviceType->id }}" :value="$serviceType->id">{{ $serviceType->label }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            @if ($this->suggestions !== [])
                <div>
                    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Touchez un moment libre') }}</p>
                    <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach ($this->suggestions as $suggestion)
                            @php($suggestionValue = $suggestion->format('Y-m-d\TH:i'))
                            <x-time-suggestion wire:key="suggestion-{{ $suggestionValue }}" :time="$suggestion" :chosen="$startsAt === $suggestionValue" wire:click="$set('startsAt', '{{ $suggestionValue }}')" />
                        @endforeach
                    </div>
                </div>
            @endif

            <flux:input type="datetime-local" wire:model="startsAt" :label="$this->suggestions === [] ? __('Date et heure') : __('Ou choisissez la date et l\'heure')" />
            <flux:textarea wire:model="description" :label="__('À faire (facultatif)')" rows="3" maxlength="3000" />
        </x-card>

        <flux:button type="submit" variant="primary" icon="check" class="h-12! w-full text-base!">{{ __('Fixer le rendez-vous') }}</flux:button>
    </form>
</div>
