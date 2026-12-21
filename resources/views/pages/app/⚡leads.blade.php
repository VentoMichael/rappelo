<?php

use App\Enums\LeadStatus;
use App\Models\Call;
use App\Models\Lead;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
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

    #[Url]
    public string $filter = 'nouvelles';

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
            ->orderByDesc('is_urgent')
            ->latest()
            ->limit(100)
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
            'nouvelles' => __('Nouvelles'),
            'attente' => __('En attente du client'),
            'confirmees' => __('Confirmées'),
            default => __('Toutes'),
        };
    }

    public function formatPhone(?string $phone): string
    {
        return PhoneNumber::format($phone);
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6" wire:poll.20s>
    <div class="flex items-center justify-between gap-4">
        <flux:heading size="xl" level="1">{{ __('Demandes') }}</flux:heading>
        <flux:button size="sm" icon="arrow-path" variant="ghost" wire:click="$refresh">{{ __('Actualiser') }}</flux:button>
    </div>

    @if ($this->missedCalls->isNotEmpty())
        <section class="space-y-2">
            <flux:heading size="sm" class="text-zinc-500">{{ __('Appels manqués sans demande') }}</flux:heading>
            @foreach ($this->missedCalls as $call)
                <div wire:key="call-{{ $call->id }}" class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                    <div>
                        <p class="font-medium">{{ $this->formatPhone($call->from_number) }}</p>
                        <p class="text-sm text-zinc-500">{{ $call->created_at->diffForHumans() }} · {{ $call->status->label() }}</p>
                    </div>
                    @if ($call->from_number)
                        <flux:button size="sm" icon="phone" href="tel:{{ $call->from_number }}">{{ __('Rappeler') }}</flux:button>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
        @foreach ($this::FILTERS as $key => $definition)
            <flux:button wire:key="filter-{{ $key }}" size="sm" :variant="$filter === $key ? 'primary' : 'outline'" wire:click="$set('filter', '{{ $key }}')">
                {{ $this->filterLabel($key) }} <span class="ms-1 opacity-70">{{ $this->counts[$key] }}</span>
            </flux:button>
        @endforeach
    </div>

    <section class="space-y-3">
        @forelse ($this->leads as $lead)
            <div wire:key="lead-{{ $lead->id }}" @class([
                'rounded-xl border bg-white p-4 dark:bg-zinc-900',
                'border-amber-400 ring-1 ring-amber-300' => $lead->is_urgent && $lead->status->isOpen(),
                'border-zinc-200 dark:border-zinc-700' => ! ($lead->is_urgent && $lead->status->isOpen()),
            ])>
                <a href="{{ route('app.leads.show', $lead) }}" wire:navigate class="block">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($lead->is_urgent)
                            <flux:badge color="amber" size="sm">{{ __('Urgent') }}</flux:badge>
                        @endif
                        <flux:badge :color="$lead->status->color()" size="sm">{{ $lead->status->label() }}</flux:badge>
                        @if (! $lead->opened_at)
                            <span class="size-2 rounded-full bg-blue-500" title="{{ __('Pas encore ouverte') }}"></span>
                        @endif
                        <span class="ms-auto text-xs text-zinc-500">{{ $lead->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="mt-2 font-semibold">{{ $lead->customer->name }} · {{ $lead->title() }}</p>
                    <p class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $lead->description }}</p>
                    <p class="mt-2 text-xs text-zinc-500">
                        {{ $lead->customer->postcode }}
                        @if ($lead->photos_count) · {{ __(':count photo(s)', ['count' => $lead->photos_count]) }} @endif
                        · {{ $lead->source->label() }}
                    </p>
                </a>
                @if ($lead->customer->phone && $lead->status->isOpen())
                    <div class="mt-3">
                        <flux:button size="sm" icon="phone" href="tel:{{ $lead->customer->phone }}">{{ $this->formatPhone($lead->customer->phone) }}</flux:button>
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center text-zinc-500 dark:border-zinc-700">
                {{ __('Aucune demande ici pour le moment.') }}
            </div>
        @endforelse
    </section>
</div>
