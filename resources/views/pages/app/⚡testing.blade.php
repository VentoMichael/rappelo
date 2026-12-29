<?php

use App\Services\Sms\SmsManager;
use App\Rules\BelgianMobile;
use App\Actions\Testing\DeleteTestData;
use App\Actions\Testing\SendTestLead;
use App\Actions\Testing\SendTestNotification;
use App\Actions\Testing\SimulateMissedCall;
use App\Enums\LeadSource;
use App\Enums\MessageStatus;
use App\Enums\TestNotification;
use App\Models\Call;
use App\Models\Company;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Support\PhoneNumber;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Tester Rappelo')] class extends Component {
    public string $testPhone = '';

    #[Validate('in:mobile,landline,hidden')]
    public string $caller = 'mobile';

    #[Validate('in:sms,mail')]
    public string $clientChannel = 'sms';

    public function mount(): void
    {
        $this->testPhone = PhoneNumber::format($this->company->phone);
    }

    /**
     * Plays a missed call: from a mobile (the caller gets the SMS), a landline
     * or a hidden number (the artisan is asked to call back).
     */
    public function simulateMissedCall(SimulateMissedCall $simulateMissedCall): void
    {
        $this->validateOnly('caller');

        if ($this->caller === 'mobile') {
            $this->validatePhone();
        }

        if (! $this->countTest()) {
            return;
        }

        $simulateMissedCall->handle($this->company, match ($this->caller) {
            'mobile' => PhoneNumber::normalize($this->testPhone),
            'landline' => '+3242345678',
            default => null,
        });

        $this->confirmSent(__('Appel simulé : les messages arrivent dans quelques secondes.'));
    }

    public function sendTestLead(SendTestLead $sendTestLead, bool $isUrgent = false): void
    {
        [$phone, $email] = $this->clientContact();

        if (! $this->countTest()) {
            return;
        }

        $sendTestLead->handle($this->company, $phone, $email, $isUrgent && $this->company->accepts_urgent);

        $this->confirmSent(__('Demande envoyée : les messages arrivent dans quelques secondes.'));
    }

    public function sendNotification(string $type, SendTestNotification $sendTestNotification): void
    {
        $notification = TestNotification::tryFrom($type);

        abort_unless(in_array($notification, [
            ...TestNotification::forArtisan($this->company),
            ...TestNotification::forClient(),
            ...TestNotification::forAccount(),
        ], true), 404);

        [$phone, $email] = $this->clientContact();

        if (! $this->countTest()) {
            return;
        }

        $sendTestNotification->handle($this->company, $notification, $phone, $email);

        $this->confirmSent(__('« :label » est en route.', ['label' => $notification->label()]));
    }

    public function deleteTests(DeleteTestData $deleteTestData): void
    {
        $deleteTestData->handle($this->company);
        unset($this->messages, $this->latestLead);

        Flux::toast(variant: 'success', text: __('Vos essais sont effacés.'));
    }

    #[Computed]
    public function company(): Company
    {
        return Auth::user()->company;
    }

    /**
     * @return Collection<int, MessageLog>
     */
    #[Computed]
    public function messages(): Collection
    {
        return MessageLog::query()
            ->where('created_at', '>=', now()->subDay())
            ->latest('id')
            ->limit(30)
            ->get();
    }

    #[Computed]
    public function latestLead(): ?Lead
    {
        return Lead::query()
            ->with(['customer', 'serviceType'])
            ->where(fn ($query) => $query
                ->where('source', LeadSource::Test)
                ->orWhereHas('call', fn ($query) => $query->whereLike('provider_call_sid', Call::TEST_PREFIX.'%')))
            ->latest('updated_at')
            ->first();
    }

    /**
     * Messages wait in the queue: without a worker nothing ever leaves.
     */
    #[Computed]
    public function isQueueStuck(): bool
    {
        return config('queue.default') === 'database'
            && DB::table('jobs')->whereNull('reserved_at')->where('available_at', '<', now()->subSeconds(20)->getTimestamp())->exists();
    }

    /**
     * Escapes the message, then makes its links clickable and short to read.
     */
    public function withLinks(string $body): HtmlString
    {
        return new HtmlString((string) preg_replace_callback(
            '~https?://[^\s<]*[^\s<.,)]~',
            fn (array $match): string => sprintf(
                '<a href="%s" target="_blank" rel="noopener" class="font-medium break-all text-brand-700 underline dark:text-brand-300">%s</a>',
                $match[0],
                e(Str::limit(html_entity_decode($match[0]), 48, '…')),
            ),
            e($body),
        ));
    }

    /**
     * The provider's own words help while setting it up, not an artisan.
     */
    public function failureReason(MessageLog $message): ?string
    {
        return match ($message->status) {
            MessageStatus::Sent => null,
            MessageStatus::Blocked => $this->company->verified_phone === null ? __('Non envoyé : confirmez d\'abord votre GSM dans « Mise en route ».') : __('Non envoyé : limite de SMS du jour ou du mois atteinte, ou envoi de SMS désactivé.'),
            MessageStatus::Failed => app()->isProduction() || blank($message->error)
                ? __('Non envoyé. Vérifiez le numéro ou l\'adresse, puis réessayez.')
                : $message->error,
        };
    }

    /**
     * How the pretend client is reached. E-mails only go to the artisan's own address.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function clientContact(): array
    {
        $this->validateOnly('clientChannel');

        if ($this->clientChannel === 'mail') {
            return [null, mb_strtolower($this->company->email)];
        }

        $this->validatePhone();

        return [PhoneNumber::normalize($this->testPhone), null];
    }

    private function validatePhone(): void
    {
        $this->validate(['testPhone' => ['required', 'string', new BelgianMobile]]);
    }

    /**
     * With a real provider a test costs real SMS, so they are limited per hour.
     */
    private function countTest(): bool
    {
        $key = 'rappelo-tests:'.$this->company->id;

        if (RateLimiter::tooManyAttempts($key, config('rappelo.tests_per_hour'))) {
            Flux::toast(variant: 'danger', text: __(':count essais par heure maximum. Réessayez dans :minutes minutes.', [
                'count' => config('rappelo.tests_per_hour'),
                'minutes' => (int) ceil(RateLimiter::availableIn($key) / 60),
            ]));
            $this->addError('tests', __('Limite d\'essais atteinte.'));

            return false;
        }

        RateLimiter::hit($key, 3600);

        return true;
    }

    private function confirmSent(string $text): void
    {
        unset($this->messages, $this->latestLead);

        Flux::toast(variant: 'success', text: $text);
    }
}; ?>

@php
    $smsSimulated = app(SmsManager::class)->isSimulated();
    $mailSimulated = in_array(config('mail.default'), ['log', 'array'], true);
    $channels = [
        'sms' => ['label' => 'SMS', 'icon' => 'chat-bubble-left-ellipsis'],
        'mail' => ['label' => __('E-mail'), 'icon' => 'envelope'],
        'push' => ['label' => __('Notification'), 'icon' => 'bell'],
    ];
    $notificationGroups = array_filter([
        ['title' => __('Ce que vous recevez'), 'types' => TestNotification::forArtisan($this->company)],
        ['title' => __('Ce que votre client reçoit'), 'types' => TestNotification::forClient()],
        ['title' => __('Votre abonnement (par e-mail)'), 'types' => TestNotification::forAccount()],
    ], fn (array $group): bool => $group['types'] !== []);
@endphp

<div class="mx-auto w-full max-w-6xl space-y-6">
    <x-page-header :title="__('Tester Rappelo')" :subtitle="__('Jouez le rôle du client et regardez ce qui se passe. Vos vrais clients ne reçoivent rien.')" />

    @if ($smsSimulated || $mailSimulated)
        <flux:callout icon="beaker" variant="secondary">
            <flux:callout.heading>
                {{ match (true) {
                    $smsSimulated && $mailSimulated => __('Les SMS et les e-mails sont simulés'),
                    $smsSimulated => __('Les SMS sont simulés'),
                    default => __('Les e-mails sont simulés'),
                } }}
            </flux:callout.heading>
            <flux:callout.text>{{ __('Ils ne partent pas vers un vrai téléphone ou une vraie boîte, mais vous les lisez ici, avec leurs liens qui fonctionnent. Les notifications sur cet appareil sont réelles.') }}</flux:callout.text>
        </flux:callout>
    @endif

    @unless ($smsSimulated)
        <flux:callout icon="chat-bubble-left-ellipsis" variant="success">
            <flux:callout.heading>{{ __('Les SMS sont réels') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Ils arrivent sur le GSM indiqué plus bas et comptent dans vos SMS du mois.') }}</flux:callout.text>
        </flux:callout>
    @endunless

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)]">
        <div class="space-y-6">
            <x-card aria-labelledby="testing-device" class="space-y-4">
                <x-section-title id="testing-device" :title="__('1. Activez les notifications')" />
                <x-push-notifications wire:ignore />
            </x-card>

            <x-card aria-labelledby="testing-call" class="space-y-4">
                <x-section-title id="testing-call" :title="__('2. Faites un faux appel manqué')" :subtitle="__('Comme si un client appelait et que vous ne décrochiez pas. Ouvrez ensuite le lien du SMS pour remplir le formulaire.')" />
                <form wire:submit="simulateMissedCall" class="space-y-4">
                    <flux:radio.group wire:model.live="caller" :label="__('Le client appelle depuis')" variant="segmented" class="max-sm:h-auto! max-sm:w-full max-[24rem]:flex-wrap">
                        <flux:radio value="mobile" :label="__('Un GSM')" />
                        <flux:radio value="landline" :label="__('Un fixe')" />
                        <flux:radio value="hidden" :label="__('Numéro masqué')" />
                    </flux:radio.group>
                    @if ($caller === 'mobile')
                        <flux:input wire:model="testPhone" type="tel" inputmode="tel" :label="__('GSM du client d\'essai')" :description="__('Mettez le vôtre : c\'est lui qui reçoit le SMS.')" class="tabular-nums" />
                    @else
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Impossible d\'envoyer un SMS à ce client : vous êtes prévenu qu\'il faut le rappeler.') }}</p>
                    @endif
                    <flux:button type="submit" variant="primary" icon="phone-x-mark" class="h-12! w-full text-base! sm:w-auto">{{ __('Simuler un appel manqué') }}</flux:button>
                </form>
            </x-card>

            <x-card aria-labelledby="testing-lead" class="space-y-4">
                <x-section-title id="testing-lead" :title="__('3. Envoyez une fausse demande')" :subtitle="__('Elle arrive dans vos demandes avec la mention « Essai ». Vous pouvez y répondre jusqu\'au rendez-vous.')" />
                <flux:radio.group wire:model.live="clientChannel" :label="__('Le client est prévenu par')" variant="segmented" class="max-sm:h-auto! max-sm:w-full max-[24rem]:flex-wrap">
                    <flux:radio value="sms" label="SMS" />
                    <flux:radio value="mail" :label="__('E-mail')" />
                </flux:radio.group>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ $clientChannel === 'mail' ? __('Les e-mails du client arrivent chez vous, à :email.', ['email' => $this->company->email]) : __('Les SMS du client arrivent au :phone.', ['phone' => $testPhone]) }}
                </p>
                <div class="grid gap-2 sm:flex sm:flex-wrap">
                    <flux:button variant="primary" icon="inbox-arrow-down" wire:click="sendTestLead" class="h-12!">{{ __('Demande normale') }}</flux:button>
                    @if ($this->company->accepts_urgent)
                        <flux:button variant="danger" icon="bolt" wire:click="sendTestLead(true)" class="h-12!">{{ __('Demande urgente') }}</flux:button>
                    @endif
                    <flux:button icon="arrow-top-right-on-square" :href="$this->company->publicUrl()" target="_blank" rel="noopener" class="h-12! max-sm:whitespace-normal!">{{ __('Remplir le formulaire moi-même') }}</flux:button>
                </div>

                @if ($this->latestLead)
                    <div class="rounded-xl border border-brand-200 bg-brand-50 p-4 dark:border-brand-800 dark:bg-brand-950">
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ __('Votre dernier essai') }}</p>
                        <p class="mt-0.5 font-semibold text-zinc-900 dark:text-white">{{ $this->latestLead->title() }} – {{ $this->latestLead->customer->name }}</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Proposez des créneaux comme artisan, puis choisissez-en un comme client.') }}</p>
                        <div class="mt-3 grid gap-2 sm:flex">
                            <flux:button icon="wrench-screwdriver" :href="route('app.leads.show', $this->latestLead)" wire:navigate>{{ __('Répondre comme artisan') }}</flux:button>
                            <flux:button icon="user" :href="$this->latestLead->trackingUrl()" target="_blank" rel="noopener">{{ __('Voir comme le client') }}</flux:button>
                        </div>
                    </div>
                @endif
            </x-card>
        </div>

        <x-card aria-labelledby="testing-messages" wire:poll.3s.visible class="space-y-4 scroll-mt-20 lg:sticky lg:top-6 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:flex lg:max-h-[calc(100vh-3rem)] lg:flex-col">
            <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
                <x-section-title id="testing-messages" :title="__('Messages envoyés')" :subtitle="__('Les dernières 24 heures, mis à jour en direct.')" />
                <flux:button size="sm" variant="ghost" icon="trash" wire:click="deleteTests" wire:confirm="{{ __('Effacer vos demandes, appels et messages d\'essai ? Vos vraies demandes restent.') }}">{{ __('Effacer les essais') }}</flux:button>
            </div>

            @if ($this->isQueueStuck)
                <flux:callout variant="warning" icon="exclamation-triangle">
                    <flux:callout.text>
                        {{ __('Des messages attendent depuis plus de 20 secondes.') }}
                        @if (app()->isLocal())
                            {{ __('Lancez « composer run dev » : il démarre aussi l\'envoi des messages.') }}
                        @endif
                    </flux:callout.text>
                </flux:callout>
            @endif

            <ul class="max-h-[70vh] space-y-3 overflow-y-auto lg:max-h-none lg:min-h-0 lg:flex-1" tabindex="0" aria-labelledby="testing-messages">
                @forelse ($this->messages as $message)
                    @php($channel = $channels[$message->channel] ?? ['label' => $message->channel, 'icon' => 'paper-airplane'])
                    <li wire:key="message-{{ $message->id }}" class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            <flux:badge size="sm" color="zinc" :icon="$channel['icon']">{{ $channel['label'] }}</flux:badge>
                            <flux:badge size="sm" :color="$message->isForClient() ? 'sky' : 'violet'">{{ $message->isForClient() ? __('Au client') : __('À vous') }}</flux:badge>
                            @if ($message->status !== MessageStatus::Sent)
                                <flux:badge size="sm" color="red">{{ $message->status->getLabel() }}</flux:badge>
                            @elseif ($message->isSimulated())
                                <flux:badge size="sm" color="amber">{{ __('Simulé') }}</flux:badge>
                            @endif
                            <span class="ms-auto text-zinc-500 tabular-nums dark:text-zinc-400">{{ $message->created_at->format('H:i') }}</span>
                        </div>
                        <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">{{ $message->channel === 'sms' ? PhoneNumber::format($message->recipient) : $message->recipient }}</p>
                        <p class="mt-1 text-sm break-words whitespace-pre-line text-zinc-800 dark:text-zinc-100">{{ $this->withLinks($message->body) }}</p>
                        @if ($reason = $this->failureReason($message))
                            <p class="mt-2 text-xs break-words text-red-700 dark:text-red-400">{{ $reason }}</p>
                        @endif
                    </li>
                @empty
                    <li class="rounded-xl border border-dashed border-zinc-300 px-4 py-10 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                        {{ __('Rien pour l\'instant. Lancez un essai : chaque SMS, e-mail et notification s\'affiche ici.') }}
                    </li>
                @endforelse
            </ul>
        </x-card>

        <x-card aria-labelledby="testing-each" class="space-y-5">
            <x-section-title id="testing-each" :title="__('4. Ou testez un seul message')" :subtitle="__('Touchez un message pour le recevoir tout de suite.')" />
            @foreach ($notificationGroups as $group)
                <div class="space-y-2">
                    <h3 class="text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $group['title'] }}</h3>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($group['types'] as $type)
                            <button
                                type="button"
                                wire:key="notification-{{ $type->value }}"
                                wire:click="sendNotification('{{ $type->value }}')"
                                wire:loading.attr="disabled"
                                wire:target="sendNotification"
                                class="flex min-h-12 items-center justify-between gap-3 rounded-xl border border-zinc-200 px-4 py-2.5 text-start text-sm font-medium text-zinc-800 transition hover:border-brand-300 hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-brand-600 disabled:opacity-60 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800"
                            >
                                {{ $type->label() }}
                                <flux:icon.paper-airplane variant="micro" class="shrink-0 text-zinc-500 dark:text-zinc-400" />
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </x-card>
    </div>
</div>
