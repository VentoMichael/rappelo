<?php

use App\Enums\LeadSource;
use App\Jobs\HandleMissedCall;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Lead;
use App\Support\PhoneNumber;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Intégration')] class extends Component {
    public string $testPhone = '';

    public function mount(): void
    {
        $this->testPhone = PhoneNumber::format($this->company->phone);
    }

    /**
     * Plays a missed call from the given mobile, so the artisan sees the SMS
     * their clients will receive. Limited to a few tests an hour.
     */
    public function simulateMissedCall(): void
    {
        $this->validate(['testPhone' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
            if (! PhoneNumber::isBelgianMobile((string) $value)) {
                $fail(__('Indiquez un GSM belge (04…).'));
            }
        }]]);

        $key = 'simulate-missed-call:'.$this->company->id;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('testPhone', __('Trois tests par heure maximum. Réessayez dans :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }

        RateLimiter::hit($key, 3600);
        HandleMissedCall::dispatch($this->company, PhoneNumber::normalize($this->testPhone), 'TEST-'.Str::uuid());
        AuditLog::record('company.missed_call_simulated', $this->company);

        Flux::toast(variant: 'success', text: __('Appel simulé : le SMS arrive dans quelques secondes.'));
    }

    #[Computed]
    public function company(): Company
    {
        return Auth::user()->company;
    }

    /**
     * Where to paste the link, each tagged with its source.
     *
     * @return array<string, array{label: string, url: string}>
     */
    #[Computed]
    public function links(): array
    {
        return collect([LeadSource::Site, LeadSource::Facebook, LeadSource::Google, LeadSource::Instagram, LeadSource::WhatsApp])
            ->mapWithKeys(fn (LeadSource $source) => [$source->value => ['label' => $source->label(), 'url' => $this->company->publicUrl($source)]])
            ->all();
    }

    #[Computed]
    public function qrCode(): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd));

        return $writer->writeString($this->company->publicUrl(LeadSource::Qr));
    }

    #[Computed]
    public function iframeCode(): string
    {
        return sprintf(
            '<iframe src="%s" title="%s" loading="lazy" style="width:100%%; border:0; min-height:760px"></iframe>',
            $this->company->embedUrl(),
            htmlspecialchars(__('Demande d\'intervention'), ENT_COMPAT),
        );
    }

    #[Computed]
    public function widgetCode(): string
    {
        return sprintf('<script src="%s" data-artisan="%s" defer></script>', asset('widget.js'), $this->company->slug);
    }

    /**
     * Number of leads per source over the last 90 days.
     *
     * @return Collection<int, array{label: string, total: int}>
     */
    #[Computed]
    public function sources(): Collection
    {
        return Lead::query()
            ->where('created_at', '>=', now()->subDays(90))
            ->selectRaw('source, count(*) as total')
            ->groupBy('source')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Lead $lead) => ['label' => $lead->source->label(), 'total' => (int) $lead->getAttribute('total')]);
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Intégration') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Votre formulaire a une seule adresse. Placez ce lien partout où vos clients vous cherchent.') }}</flux:text>
    </div>

    <flux:card class="space-y-3">
        <flux:heading>{{ __('1. Renvoi des appels manqués') }}</flux:heading>
        @if ($this->company->twilio_number)
            <flux:text>{{ __('Sur votre GSM, composez ce code puis appuyez sur Appeler. Les appels sans réponse arriveront sur Rappelo.') }}</flux:text>
            <p class="rounded-lg bg-zinc-100 px-4 py-3 text-center font-mono text-xl dark:bg-zinc-800">**61*{{ $this->company->twilio_number }}#</p>
            <flux:text class="text-sm">{{ __('Pour le retirer : ##61#. Vérifiez que le renvoi d\'appel est inclus dans votre abonnement mobile.') }}</flux:text>
        @else
            <flux:callout icon="information-circle">
                <flux:callout.text>{{ __('Votre numéro Rappelo sera activé lors de l\'installation. Le code de renvoi apparaîtra ici.') }}</flux:callout.text>
            </flux:callout>
        @endif
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading>{{ __('Tester comme un client') }}</flux:heading>
        <flux:text>{{ __('Simulez un appel manqué : ce GSM reçoit le SMS que reçoivent vos clients, avec le lien vers votre formulaire.') }}</flux:text>
        <form wire:submit="simulateMissedCall" class="space-y-3">
            <flux:input wire:model="testPhone" type="tel" inputmode="tel" class="sm:max-w-xs" :label="__('GSM qui reçoit le test')" />
            <flux:button type="submit" icon="phone-x-mark" variant="primary">{{ __('Simuler un appel manqué') }}</flux:button>
        </form>
        <flux:text class="text-sm">{{ __('Un même numéro ne reçoit qu\'un SMS par 24 heures, comme pour un vrai client.') }}</flux:text>
    </flux:card>

    <flux:card class="space-y-4">
        <flux:heading>{{ __('2. Votre lien') }}</flux:heading>
        @foreach ($this->links as $key => $link)
            <div wire:key="link-{{ $key }}">
                <flux:input :label="$link['label']" :value="$link['url']" readonly copyable />
            </div>
        @endforeach
        <flux:text class="text-sm">{{ __('Facebook : bouton d\'action de la page + publication épinglée. Google : champ « site web » ou lien de rendez-vous. WhatsApp Business : message d\'absence.') }}</flux:text>
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading>{{ __('3. QR code') }}</flux:heading>
        <flux:text>{{ __('Pour la camionnette, les cartes de visite et les devis.') }}</flux:text>
        <div class="flex flex-wrap items-center gap-4">
            <div class="rounded-lg bg-white p-2">{!! $this->qrCode !!}</div>
            <flux:button icon="arrow-down-tray" href="data:image/svg+xml;base64,{{ base64_encode($this->qrCode) }}" download="rappelo-{{ $this->company->slug }}.svg">{{ __('Télécharger') }}</flux:button>
        </div>
    </flux:card>

    <flux:card class="space-y-4">
        <flux:heading>{{ __('4. Sur votre site') }}</flux:heading>
        <flux:textarea :label="__('Widget (recommandé) : un bouton flottant sur tout le site')" rows="2" readonly class="font-mono text-xs">{{ $this->widgetCode }}</flux:textarea>
        <flux:textarea :label="__('Ou iframe, dans la page Contact')" rows="3" readonly class="font-mono text-xs">{{ $this->iframeCode }}</flux:textarea>
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading>{{ __('D\'où viennent vos demandes (90 jours)') }}</flux:heading>
        @forelse ($this->sources as $source)
            <div wire:key="source-{{ $loop->index }}" class="flex justify-between border-b border-zinc-100 py-1 last:border-0 dark:border-zinc-800">
                <span>{{ $source['label'] }}</span>
                <span class="font-semibold">{{ $source['total'] }}</span>
            </div>
        @empty
            <flux:text>{{ __('Pas encore de demande.') }}</flux:text>
        @endforelse
    </flux:card>
</div>
