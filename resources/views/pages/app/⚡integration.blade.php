<?php

use App\Enums\LeadSource;
use App\Models\Company;
use App\Models\Lead;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Intégration')] class extends Component {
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
            ->where('source', '!=', LeadSource::Test)
            ->selectRaw('source, count(*) as total')
            ->groupBy('source')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Lead $lead) => ['label' => $lead->source->label(), 'total' => (int) $lead->getAttribute('total')]);
    }
}; ?>

@php
    $formUrl = $this->company->publicUrl();
    $sourceHints = [
        'site' => __('Un bouton « Demander une intervention » sur votre site.'),
        'facebook' => __('Bouton d\'action de la page et publication épinglée.'),
        'google' => __('Champ « site web » ou lien de rendez-vous de votre fiche.'),
        'instagram' => __('Le lien de votre bio.'),
        'whatsapp' => __('Votre message d\'absence WhatsApp Business.'),
    ];
@endphp

<div
    class="mx-auto w-full max-w-3xl space-y-6"
    x-data="{
        copiedKey: null,
        async copy(text, key) {
            try {
                await navigator.clipboard.writeText(text);
            } catch (error) {
                const field = document.createElement('textarea');
                field.value = text;
                document.body.appendChild(field);
                field.select();
                document.execCommand('copy');
                field.remove();
            }
            this.copiedKey = key;
            clearTimeout(this.copiedTimer);
            this.copiedTimer = setTimeout(() => this.copiedKey = null, 2000);
        },
    }"
>
    <x-page-header :title="__('Intégration')" :subtitle="__('Votre formulaire a une seule adresse. Placez ce lien partout où vos clients vous cherchent.')" />

    <p class="sr-only" aria-live="polite" x-text="copiedKey ? @js(__('Copié dans le presse-papiers.')) : ''"></p>

    {{-- The one link to share --}}
    <section aria-labelledby="share-title" class="overflow-hidden rounded-2xl border border-brand-200 bg-gradient-to-br from-brand-50 to-white shadow-xs dark:border-brand-800 dark:from-brand-950 dark:to-zinc-900">
        <div class="space-y-4 p-4 sm:p-6">
            <div>
                <x-section-title id="share-title" :title="__('Votre lien de demande')" />
                <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Le client décrit son problème, ajoute des photos, et vous recevez tout ici.') }}</p>
            </div>
            <p class="truncate rounded-xl border border-brand-100 bg-white px-4 py-3 font-mono text-sm text-zinc-800 dark:border-brand-900 dark:bg-zinc-900 dark:text-zinc-200">{{ $formUrl }}</p>
            <div class="grid gap-2 sm:grid-cols-3">
                <flux:button variant="primary" class="h-12! w-full text-base!" x-on:click="copy(@js($formUrl), 'main')">
                    <span x-show="copiedKey !== 'main'" class="inline-flex items-center gap-2"><flux:icon.clipboard-document variant="micro" />{{ __('Copier le lien') }}</span>
                    <span x-show="copiedKey === 'main'" x-cloak class="inline-flex items-center gap-2"><flux:icon.check variant="micro" />{{ __('Lien copié !') }}</span>
                </flux:button>
                <flux:button icon="qr-code" href="#qr-code" class="h-12! w-full">{{ __('QR code') }}</flux:button>
                <flux:button icon="arrow-top-right-on-square" :href="$formUrl" target="_blank" rel="noopener" class="h-12! w-full">{{ __('Voir mon formulaire') }}</flux:button>
            </div>
        </div>
    </section>

    {{-- Missed call forwarding --}}
    <x-card aria-labelledby="forwarding-title" class="space-y-4">
        <div class="flex items-start gap-3">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white" aria-hidden="true">1</span>
            <x-section-title id="forwarding-title" :title="__('Renvoyez vos appels manqués')" :subtitle="__('À faire une seule fois, sur votre GSM.')" />
        </div>

        @if ($this->company->twilio_number)
            @php($forwardingCode = $this->company->forwardingCode())
            <p class="text-sm text-zinc-700 sm:ps-11 dark:text-zinc-300">{{ __('Sur votre GSM, composez ce code puis appuyez sur Appeler. Les appels sans réponse arriveront sur Rappelo.') }}</p>
            <div class="flex items-center gap-2 rounded-xl bg-zinc-100 p-2 ps-4 sm:ms-11 dark:bg-zinc-800">
                <p class="min-w-0 flex-1 truncate font-mono text-xl font-semibold tracking-wide text-zinc-900 tabular-nums dark:text-white">{{ $forwardingCode }}</p>
                <flux:button x-on:click="copy(@js($forwardingCode), 'forwarding')" :aria-label="__('Copier le code')">
                    <span x-show="copiedKey !== 'forwarding'" class="inline-flex items-center gap-2"><flux:icon.clipboard-document variant="micro" /><span class="max-sm:sr-only">{{ __('Copier') }}</span></span>
                    <span x-show="copiedKey === 'forwarding'" x-cloak class="inline-flex items-center gap-2 text-green-700 dark:text-green-400"><flux:icon.check variant="micro" /><span class="max-sm:sr-only">{{ __('Copié !') }}</span></span>
                </flux:button>
            </div>
            <p class="text-sm text-zinc-500 sm:ps-11 dark:text-zinc-400">{{ __('Pour le retirer : ##61#. Vérifiez que le renvoi d\'appel est inclus dans votre abonnement mobile.') }}</p>
        @else
            <flux:callout icon="information-circle">
                <flux:callout.text>{{ __('Le code de renvoi apparaîtra ici dès que votre numéro Rappelo sera actif.') }} <flux:callout.link :href="route('app.start')" wire:navigate>{{ __('Voir où j\'en suis') }}</flux:callout.link></flux:callout.text>
            </flux:callout>
        @endif
    </x-card>

    {{-- Missed call simulator --}}
    <x-card aria-labelledby="simulator-title" class="space-y-4">
        <div class="flex items-start gap-3">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white" aria-hidden="true">2</span>
            <x-section-title id="simulator-title" :title="__('Tester comme un client')" :subtitle="__('Simulez un appel manqué ou une demande, et voyez chaque message que vos clients et vous recevez.')" />
        </div>
        <div class="sm:ms-11">
            <flux:button icon="beaker" :href="route('app.testing')" wire:navigate class="w-full sm:w-auto">{{ __('Ouvrir la page d\'essai') }}</flux:button>
        </div>
    </x-card>

    {{-- Where to put the link --}}
    <x-card aria-labelledby="links-title" class="space-y-4">
        <div class="flex items-start gap-3">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white" aria-hidden="true">3</span>
            <x-section-title id="links-title" :title="__('Placez votre lien partout')" :subtitle="__('Un lien par endroit : vous saurez d\'où viennent vos demandes.')" />
        </div>
        <ul class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 sm:ms-11 dark:divide-zinc-800 dark:border-zinc-700">
            @foreach ($this->links as $key => $link)
                <li wire:key="link-{{ $key }}" class="flex items-center gap-3 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-zinc-900 dark:text-white">{{ $link['label'] }}</p>
                        @if (isset($sourceHints[$key]))
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $sourceHints[$key] }}</p>
                        @endif
                        <p class="mt-1 truncate font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ $link['url'] }}</p>
                    </div>
                    <flux:button size="sm" class="shrink-0" x-on:click="copy(@js($link['url']), @js($key))" :aria-label="__('Copier le lien :source', ['source' => $link['label']])">
                        <span x-show="copiedKey !== @js($key)" class="inline-flex items-center gap-1.5"><flux:icon.clipboard-document variant="micro" />{{ __('Copier') }}</span>
                        <span x-show="copiedKey === @js($key)" x-cloak class="inline-flex items-center gap-1.5 text-green-700 dark:text-green-400"><flux:icon.check variant="micro" />{{ __('Copié !') }}</span>
                    </flux:button>
                </li>
            @endforeach
        </ul>
    </x-card>

    {{-- QR code --}}
    <x-card id="qr-code" aria-labelledby="qr-title" class="scroll-mt-20 space-y-4">
        <div class="flex items-start gap-3">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white" aria-hidden="true">4</span>
            <x-section-title id="qr-title" :title="__('QR code')" :subtitle="__('Pour la camionnette, les cartes de visite et les devis.')" />
        </div>
        <div class="flex flex-col items-center gap-4 sm:ms-11 sm:flex-row sm:items-center">
            <div class="rounded-2xl border border-zinc-200 bg-white p-3 shadow-xs [&_svg]:size-44 dark:border-zinc-700">{!! $this->qrCode !!}</div>
            <div class="w-full space-y-2 sm:w-auto">
                <flux:button icon="arrow-down-tray" class="w-full" href="data:image/svg+xml;base64,{{ base64_encode($this->qrCode) }}" download="rappelo-{{ $this->company->slug }}.svg">{{ __('Télécharger le QR code') }}</flux:button>
                <p class="text-center text-xs text-zinc-500 sm:text-start dark:text-zinc-400">{{ __('Fichier SVG, net à toutes les tailles. Votre imprimeur le connaît.') }}</p>
            </div>
        </div>
    </x-card>

    {{-- Website --}}
    <x-card aria-labelledby="website-title" class="space-y-4">
        <div class="flex items-start gap-3">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white" aria-hidden="true">5</span>
            <x-section-title id="website-title" :title="__('Sur votre site')" :subtitle="__('Copiez ce code et envoyez-le à la personne qui gère votre site.')" />
        </div>

        @foreach ([
            'widget' => ['label' => __('Widget (recommandé) : un bouton flottant sur tout le site'), 'code' => $this->widgetCode],
            'iframe' => ['label' => __('Ou iframe, dans la page Contact'), 'code' => $this->iframeCode],
        ] as $snippetKey => $snippet)
            <div class="space-y-2 sm:ms-11">
                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $snippet['label'] }}</p>
                <div class="overflow-hidden rounded-xl bg-zinc-900 dark:bg-black/40">
                    <div class="flex items-center justify-between border-b border-white/10 px-3 py-1.5">
                        <span class="text-xs font-medium text-zinc-400">HTML</span>
                        <button type="button" x-on:click="copy(@js($snippet['code']), @js($snippetKey))" class="inline-flex min-h-9 items-center gap-1.5 rounded-md px-2 text-xs font-medium text-zinc-200 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-brand-400">
                            <span x-show="copiedKey !== @js($snippetKey)" class="inline-flex items-center gap-1.5"><flux:icon.clipboard-document variant="micro" />{{ __('Copier le code') }}</span>
                            <span x-show="copiedKey === @js($snippetKey)" x-cloak class="inline-flex items-center gap-1.5 text-green-400"><flux:icon.check variant="micro" />{{ __('Copié !') }}</span>
                        </button>
                    </div>
                    <pre class="p-3 font-mono text-xs leading-relaxed break-all whitespace-pre-wrap text-zinc-100"><code>{{ $snippet['code'] }}</code></pre>
                </div>
            </div>
        @endforeach
    </x-card>

    {{-- Where requests come from --}}
    <x-card aria-labelledby="sources-title" class="space-y-4">
        <x-section-title id="sources-title" :title="__('D\'où viennent vos demandes (90 jours)')" />
        @php($maxSourceTotal = max(1, (int) $this->sources->max('total')))
        @forelse ($this->sources as $source)
            <div wire:key="source-{{ $loop->index }}" class="space-y-1.5">
                <div class="flex justify-between text-sm">
                    <span class="text-zinc-700 dark:text-zinc-300">{{ $source['label'] }}</span>
                    <span class="font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $source['total'] }}</span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800" aria-hidden="true">
                    <div class="h-full rounded-full bg-brand-600" style="width: {{ round($source['total'] / $maxSourceTotal * 100) }}%"></div>
                </div>
            </div>
        @empty
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Pas encore de demande.') }}</p>
        @endforelse
    </x-card>
</div>
