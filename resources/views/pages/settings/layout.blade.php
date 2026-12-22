@php
    $settingsTabs = [
        ['route' => 'profile.edit', 'icon' => 'user-circle', 'label' => __('Profile')],
        ['route' => 'security.edit', 'icon' => 'shield-check', 'label' => __('Security')],
        ['route' => 'appearance.edit', 'icon' => 'sun', 'label' => __('Appearance')],
    ];
@endphp

<div class="mx-auto w-full max-w-4xl space-y-6">
    <x-page-header :title="__('Settings')" :subtitle="__('Manage your profile and account settings')" />

    <div class="flex flex-col gap-6 md:flex-row md:items-start">
        <nav aria-label="{{ __('Settings') }}" class="md:w-52 md:shrink-0">
            <ul class="grid grid-cols-3 gap-1 rounded-xl bg-zinc-200/70 p-1 md:flex md:flex-col md:bg-transparent md:p-0 dark:bg-zinc-800 md:dark:bg-transparent">
                @foreach ($settingsTabs as $tab)
                    @php($isCurrent = request()->routeIs($tab['route']))
                    <li>
                        <a
                            href="{{ route($tab['route']) }}"
                            wire:navigate
                            @if ($isCurrent) aria-current="page" @endif
                            @class([
                                'flex min-h-10 items-center justify-center gap-2 rounded-lg px-3 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-brand-600 md:min-h-11 md:justify-start',
                                'bg-white text-zinc-900 shadow-sm md:border md:border-zinc-200 dark:bg-zinc-700 dark:text-white md:dark:border-zinc-700 md:dark:bg-zinc-900' => $isCurrent,
                                'text-zinc-600 hover:text-zinc-900 md:hover:bg-white/70 dark:text-zinc-400 dark:hover:text-white md:dark:hover:bg-zinc-900/60' => ! $isCurrent,
                            ])
                        >
                            <flux:icon :name="$tab['icon']" variant="micro" class="max-md:hidden" />
                            {{ $tab['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <section aria-labelledby="settings-section-title" class="min-w-0 flex-1 rounded-2xl border border-zinc-200 bg-white p-4 shadow-xs sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
            <h2 id="settings-section-title" class="text-base font-semibold text-zinc-900 dark:text-white">{{ $heading ?? '' }}</h2>
            @if (filled($subheading ?? null))
                <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $subheading }}</p>
            @endif

            <div class="mt-6 w-full max-w-lg">
                {{ $slot }}
            </div>
        </section>
    </div>
</div>
