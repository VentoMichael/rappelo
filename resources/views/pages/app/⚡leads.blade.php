<?php

use App\Enums\LeadStatus;
use App\Models\Call;
use App\Models\Lead;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Demandes')] class extends Component {
    /**
     * Filter keys mapped to the lead statuses they show.
     */
    public const FILTERS = [
        'nouvelles' => ['statuses' => [LeadStatus::New, LeadStatus::CallingBack]],
        'attente' => ['statuses' => [LeadStatus::SlotsProposed]],
        'confirmees' => ['statuses' => [LeadStatus::Confirmed]],
        'toutes' => ['statuses' => []],
    ];

    private const PER_PAGE = 50;

    #[Url]
    public string $filter = 'nouvelles';

    #[Locked]
    public int $limit = self::PER_PAGE;

    public function updatedFilter(): void
    {
        $this->limit = self::PER_PAGE;
    }

    public function showMore(): void
    {
        $this->limit += self::PER_PAGE;
    }

    /**
     * @return Collection<int, Lead>
     */
    #[Computed]
    public function leads(): Collection
    {
        $statuses = (self::FILTERS[$this->filter] ?? self::FILTERS['nouvelles'])['statuses'];

        return Lead::query()
            ->with(['customer', 'serviceType'])
            ->withCount('photos')
            ->when($statuses !== [], fn ($query) => $query->whereIn('status', $statuses))
            ->when($this->filter !== 'toutes', fn ($query) => $query->orderByDesc('is_urgent'))
            ->latest()
            ->limit($this->limit)
            ->get();
    }

    /**
     * Missed calls of the last 7 days that have not turned into a request yet.
     *
     * @return Collection<int, Call>
     */
    #[Computed]
    public function missedCalls(): Collection
    {
        return Call::query()
            ->whereNull('lead_id')
            ->where('created_at', '>=', now()->subDays(7))
            ->latest()
            ->limit(20)
            ->get();
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function counts(): array
    {
        $counts = Lead::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(self::FILTERS)
            ->map(fn (array $filter) => $filter['statuses'] === []
                ? (int) $counts->sum()
                : (int) collect($filter['statuses'])->sum(fn (LeadStatus $status) => $counts[$status->value] ?? 0))
            ->all();
    }

    public function filterLabel(string $filter): string
    {
        return match ($filter) {
            'nouvelles' => __('À traiter'),
            'attente' => __('En attente'),
            'confirmees' => __('Confirmées'),
            default => __('Toutes'),
        };
    }

    public function initials(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

}; ?>

<div class="mx-auto w-full max-w-4xl space-y-6" wire:poll.20s>
    <x-page-header
        :title="__('Demandes')"
        :subtitle="$this->counts['nouvelles'] > 0
            ? trans_choice(':count demande à traiter|:count demandes à traiter', $this->counts['nouvelles'], ['count' => $this->counts['nouvelles']])
            : __('Tout est à jour.')"
    >
        <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="$refresh" :aria-label="__('Actualiser')">
            <span class="max-sm:sr-only">{{ __('Actualiser') }}</span>
        </flux:button>
    </x-page-header>

    @if (auth()->user()->company->setup_completed_at === null)
        <a href="{{ route('app.start') }}" wire:navigate class="flex items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 dark:border-brand-800 dark:bg-brand-950">
            <flux:icon.rocket-launch class="size-6 shrink-0 text-brand-600 dark:text-brand-300" />
            <span class="min-w-0 flex-1">
                <span class="block font-semibold text-brand-900 dark:text-white">{{ __('Terminez la mise en route') }}</span>
                <span class="block text-sm text-zinc-600 dark:text-zinc-300">{{ __('Pour que vos appels manqués arrivent ici.') }}</span>
            </span>
            <flux:icon.chevron-right variant="mini" class="shrink-0 text-brand-600 dark:text-brand-300" />
        </a>
    @endif

    <x-push-notifications prompt wire:ignore />

    @if ($this->missedCalls->isNotEmpty())
        <section aria-labelledby="missed-calls-title" class="overflow-hidden rounded-2xl border border-amber-200 bg-amber-50/70 dark:border-amber-500/30 dark:bg-amber-500/10">
            <div class="flex items-center gap-2 px-4 pt-3 pb-2">
                <flux:icon.phone-x-mark variant="mini" class="text-amber-600 dark:text-amber-400" />
                <h2 id="missed-calls-title" class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                    {{ trans_choice(':count appel manqué sans demande|:count appels manqués sans demande', $this->missedCalls->count(), ['count' => $this->missedCalls->count()]) }}
                </h2>
            </div>
            <ul class="divide-y divide-amber-200/70 dark:divide-amber-500/20">
                @foreach ($this->missedCalls as $call)
                    <li wire:key="call-{{ $call->id }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="font-semibold tabular-nums text-zinc-900 dark:text-white">{{ PhoneNumber::format($call->from_number) }}</p>
                            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $call->created_at->diffForHumans() }} · {{ $call->status->label() }}</p>
                        </div>
                        @if ($call->from_number)
                            <div class="flex flex-wrap gap-2 max-sm:w-full">
                                <flux:button size="sm" icon="calendar-days" :href="route('app.agenda.create', ['appel' => $call->id])" wire:navigate class="max-sm:flex-1">{{ __('Fixer un rendez-vous') }}</flux:button>
                                <flux:button size="sm" icon="phone" href="tel:{{ $call->from_number }}" class="max-sm:flex-1">{{ __('Rappeler') }}</flux:button>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="-mx-4 overflow-x-auto [scrollbar-width:none] px-4 sm:mx-0 sm:px-0" role="tablist" aria-label="{{ __('Filtrer les demandes') }}">
        <div class="inline-flex min-w-max gap-1 rounded-xl bg-zinc-200/70 p-1 dark:bg-zinc-800">
            @foreach ($this::FILTERS as $key => $definition)
                @php($isActive = $filter === $key)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    wire:key="filter-{{ $key }}"
                    wire:click="$set('filter', '{{ $key }}')"
                    @class([
                        'inline-flex min-h-10 items-center gap-2 rounded-lg px-3.5 text-sm font-medium whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-brand-600',
                        'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $isActive,
                        'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' => ! $isActive,
                    ])
                >
                    {{ $this->filterLabel($key) }}
                    <span @class([
                        'min-w-6 rounded-full px-1.5 text-center text-xs font-semibold tabular-nums',
                        'bg-brand-600 text-white' => $isActive && $key === 'nouvelles' && $this->counts[$key] > 0,
                        'bg-zinc-100 text-zinc-600 dark:bg-zinc-600 dark:text-zinc-200' => ! ($isActive && $key === 'nouvelles' && $this->counts[$key] > 0),
                    ])>{{ $this->counts[$key] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <section class="space-y-3" aria-live="polite">
        @forelse ($this->leads as $lead)
            @php($isUrgent = $lead->is_urgent && $lead->status->isOpen())
            <article wire:key="lead-{{ $lead->id }}" @class([
                'group relative rounded-2xl border bg-white shadow-xs transition hover:shadow-md dark:bg-zinc-900',
                'border-red-300 ring-1 ring-red-200 dark:border-red-500/50 dark:ring-red-500/20' => $isUrgent,
                'border-zinc-200 dark:border-zinc-800' => ! $isUrgent,
            ])>
                <a href="{{ route('app.leads.show', $lead) }}" wire:navigate class="flex gap-3 rounded-2xl p-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:gap-4">
                    <div @class([
                        'flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                        'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300' => $isUrgent,
                        'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300' => ! $isUrgent,
                    ]) aria-hidden="true">{{ $this->initials($lead->customer->name) }}</div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                                    <span class="truncate">{{ $lead->customer->name }}</span>
                                    @if (! $lead->opened_at)
                                        <span class="size-2 shrink-0 rounded-full bg-brand-600" title="{{ __('Pas encore ouverte') }}"></span>
                                        <span class="sr-only">{{ __('Pas encore ouverte') }}</span>
                                    @endif
                                </p>
                                <p class="truncate text-sm text-zinc-600 dark:text-zinc-300">{{ $lead->title() }}</p>
                            </div>
                            <time datetime="{{ $lead->created_at->toIso8601String() }}" class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $lead->created_at->diffForHumans(short: true) }}</time>
                        </div>

                        @if ($lead->description)
                            <p class="mt-2 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $lead->description }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 text-xs text-zinc-500 dark:text-zinc-400">
                            @if ($lead->is_urgent)
                                <flux:badge color="red" size="sm" icon="exclamation-triangle">{{ __('Urgent') }}</flux:badge>
                            @endif
                            <flux:badge :color="$lead->status->color()" size="sm">{{ $lead->status->label() }}</flux:badge>
                            @if ($lead->customer->postcode)
                                <span class="inline-flex items-center gap-1"><flux:icon.map-pin variant="micro" />{{ $lead->customer->postcode }}</span>
                            @endif
                            @if ($lead->photos_count)
                                <span class="inline-flex items-center gap-1"><flux:icon.camera variant="micro" />{{ $lead->photos_count }}</span>
                            @endif
                            <span>{{ $lead->source->label() }}</span>
                        </div>
                    </div>
                </a>

                @if ($lead->customer->phone && $lead->status->isOpen())
                    <div class="border-t border-zinc-100 px-4 py-2.5 dark:border-zinc-800">
                        <flux:button size="sm" variant="ghost" icon="phone" href="tel:{{ $lead->customer->phone }}" class="-ms-2">
                            {{ __('Appeler :phone', ['phone' => PhoneNumber::format($lead->customer->phone)]) }}
                        </flux:button>
                    </div>
                @endif
            </article>
        @empty
            @if ($this->counts['toutes'] === 0)
                <x-empty-state icon="inbox" :title="__('Aucune demande pour l\'instant')" :description="__('Vos demandes arrivent ici dès qu\'un client remplit votre formulaire, après un appel manqué ou depuis votre site.')">
                    <flux:button variant="primary" icon="qr-code" :href="route('app.integration')" wire:navigate>{{ __('Partager mon formulaire') }}</flux:button>
                </x-empty-state>
            @elseif ($filter === 'nouvelles')
                <x-empty-state icon="check-circle" :title="__('Rien à traiter')" :description="__('Toutes vos demandes ont reçu une réponse. Bon travail !')">
                    <flux:button wire:click="$set('filter', 'toutes')">{{ __('Voir toutes les demandes') }}</flux:button>
                </x-empty-state>
            @else
                <x-empty-state icon="inbox" :title="__('Aucune demande ici')">
                    <flux:button wire:click="$set('filter', 'toutes')">{{ __('Voir toutes les demandes') }}</flux:button>
                </x-empty-state>
            @endif
        @endforelse

        @if ($this->leads->count() === $limit)
            <flux:button wire:click="showMore" class="w-full">{{ __('Afficher plus de demandes') }}</flux:button>
        @endif
    </section>
</div>
