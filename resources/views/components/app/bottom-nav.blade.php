@props([
    'openLeads' => 0,
])

{{--
    Thumb-friendly tab bar for phones: artisans use Rappelo on the job site,
    so the four daily screens stay one tap away. Hidden from lg up.
--}}
@php
    $tabs = [
        ['route' => 'app.leads', 'match' => 'app.leads*', 'icon' => 'inbox', 'label' => __('Demandes'), 'badge' => $openLeads],
        ['route' => 'app.agenda', 'match' => 'app.agenda*', 'icon' => 'calendar-days', 'label' => __('Agenda'), 'badge' => 0],
        ['route' => 'app.customers', 'match' => 'app.customers*', 'icon' => 'users', 'label' => __('Clients'), 'badge' => 0],
        ['route' => 'app.settings', 'match' => 'app.settings', 'icon' => 'adjustments-horizontal', 'label' => __('Réglages'), 'badge' => 0],
    ];
@endphp

<nav aria-label="{{ __('Navigation principale') }}" class="fixed inset-x-0 bottom-0 z-40 border-t border-zinc-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden dark:border-zinc-800 dark:bg-zinc-900/95">
    <ul class="mx-auto grid max-w-md grid-cols-4">
        @foreach ($tabs as $tab)
            @php($isCurrent = request()->routeIs($tab['match']))
            <li>
                <a
                    href="{{ route($tab['route']) }}"
                    wire:navigate
                    @if ($isCurrent) aria-current="page" @endif
                    @class([
                        'relative flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] font-medium transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600',
                        'text-brand-700 dark:text-brand-300' => $isCurrent,
                        'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white' => ! $isCurrent,
                    ])
                >
                    @if ($isCurrent)
                        <span class="absolute inset-x-6 top-0 h-0.5 rounded-full bg-brand-600 dark:bg-brand-400" aria-hidden="true"></span>
                    @endif
                    <span class="relative">
                        <flux:icon :name="$tab['icon']" :variant="$isCurrent ? 'solid' : 'outline'" class="size-6" />
                        @if ($tab['badge'] > 0)
                            <span class="absolute -end-2.5 -top-1.5 flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-5 text-white ring-2 ring-white dark:ring-zinc-900">
                                {{ $tab['badge'] > 99 ? '99+' : $tab['badge'] }}
                            </span>
                        @endif
                    </span>
                    {{ $tab['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
