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

    public function formatPhone(?string $phone): string
    {
        return PhoneNumber::format($phone);
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:heading size="xl" level="1">{{ __('Clients') }}</flux:heading>
        <div class="flex gap-2">
            <flux:button size="sm" icon="arrow-down-tray" :href="route('app.export.customers')">{{ __('Clients (CSV)') }}</flux:button>
            <flux:button size="sm" icon="arrow-down-tray" :href="route('app.export.leads')">{{ __('Demandes (CSV)') }}</flux:button>
        </div>
    </div>

    <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Nom, téléphone, e-mail ou code postal')" />

    <flux:table :paginate="$this->customers">
        <flux:table.columns>
            <flux:table.column>{{ __('Nom') }}</flux:table.column>
            <flux:table.column>{{ __('Téléphone') }}</flux:table.column>
            <flux:table.column class="max-sm:hidden">{{ __('Code postal') }}</flux:table.column>
            <flux:table.column>{{ __('Demandes') }}</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($this->customers as $customer)
                <flux:table.row :key="$customer->id">
                    <flux:table.cell>
                        <flux:link :href="route('app.customers.show', $customer)" wire:navigate>{{ $customer->name }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($customer->phone)
                            <a href="tel:{{ $customer->phone }}">{{ $this->formatPhone($customer->phone) }}</a>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="max-sm:hidden">{{ $customer->postcode }}</flux:table.cell>
                    <flux:table.cell>{{ $customer->leads_count }}</flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</div>
