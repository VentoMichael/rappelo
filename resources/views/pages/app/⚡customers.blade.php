<?php

use App\Models\Customer;
use App\Support\PhoneNumber;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Clients')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Customer>
     */
    #[Computed]
    public function customers(): LengthAwarePaginator
    {
        $term = trim($this->search);
        $phone = PhoneNumber::normalize($term);

        return Customer::query()
            ->withCount('leads')
            ->when($term !== '', fn ($query) => $query->where(function ($query) use ($term, $phone): void {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('postcode', $term)
                    ->when($phone, fn ($query) => $query->orWhere('phone', $phone));
            }))
            ->orderBy('name')
            ->paginate(25);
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

<div class="mx-auto w-full max-w-4xl space-y-6">
    <x-page-header
        :title="__('Clients')"
        :subtitle="$this->customers->total() > 0 && $search === '' ? trans_choice(':count client|:count clients', $this->customers->total(), ['count' => $this->customers->total()]) : null"
    >
        <flux:dropdown position="bottom" align="end">
            <flux:button size="sm" icon="arrow-down-tray" icon:trailing="chevron-down">{{ __('Exporter') }}</flux:button>
            <flux:menu>
                <flux:menu.item icon="users" :href="route('app.export.customers')">{{ __('Clients (CSV)') }}</flux:menu.item>
                <flux:menu.item icon="inbox" :href="route('app.export.leads')">{{ __('Demandes (CSV)') }}</flux:menu.item>
            </flux:menu>
        </flux:dropdown>
    </x-page-header>

    <flux:input
        wire:model.live.debounce.300ms="search"
        type="search"
        icon="magnifying-glass"
        clearable
        :placeholder="__('Nom, téléphone, code postal…')"
        :aria-label="__('Rechercher un client')"
        class="[&_input]:h-12 [&_input]:text-base"
    />

    @if ($this->customers->isNotEmpty())
        <ul class="divide-y divide-zinc-100 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-xs dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900" wire:loading.class="opacity-60" wire:target="search">
            @foreach ($this->customers as $customer)
                <li wire:key="customer-{{ $customer->id }}" class="flex items-center gap-2 pe-3">
                    <a href="{{ route('app.customers.show', $customer) }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3 px-4 py-3 transition hover:bg-zinc-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600 sm:gap-4 dark:hover:bg-zinc-800/60">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 dark:bg-brand-950 dark:text-brand-300" aria-hidden="true">{{ $this->initials($customer->name) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold text-zinc-900 dark:text-white">{{ $customer->name }}</span>
                            <span class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-zinc-500 dark:text-zinc-400">
                                @if ($customer->phone)
                                    <span class="tabular-nums">{{ PhoneNumber::format($customer->phone) }}</span>
                                @endif
                                @if ($customer->postcode)
                                    <span class="inline-flex items-center gap-1"><flux:icon.map-pin variant="micro" />{{ $customer->postcode }}</span>
                                @endif
                                <span class="inline-flex items-center gap-1"><flux:icon.inbox variant="micro" />{{ trans_choice(':count demande|:count demandes', $customer->leads_count, ['count' => $customer->leads_count]) }}</span>
                            </span>
                        </span>
                        <flux:icon.chevron-right variant="mini" class="shrink-0 text-zinc-400 max-sm:hidden" />
                    </a>
                    @if ($customer->phone)
                        <flux:button variant="ghost" icon="phone" href="tel:{{ $customer->phone }}" :aria-label="__('Appeler :name', ['name' => $customer->name])" class="size-11!" />
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($this->customers->hasPages())
            <flux:pagination :paginator="$this->customers" />
        @endif
    @elseif ($search !== '')
        <x-empty-state icon="magnifying-glass" :title="__('Aucun client trouvé')" :description="__('Essayez un autre nom, numéro de téléphone ou code postal.')">
            <flux:button wire:click="$set('search', '')">{{ __('Effacer la recherche') }}</flux:button>
        </x-empty-state>
    @else
        <x-empty-state icon="users" :title="__('Pas encore de client')" :description="__('Chaque nouvelle demande ajoute automatiquement le client ici, avec son historique.')">
            <flux:button :href="route('app.integration')" wire:navigate icon="qr-code">{{ __('Partager mon formulaire') }}</flux:button>
        </x-empty-state>
    @endif
</div>
