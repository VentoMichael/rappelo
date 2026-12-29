@props([
    'id',
    'title',
    'subtitle' => null,
    'icon',
])

{{--
    A card that shows only its title until it is opened, for long pages.
    It opens by itself when one of its fields is refused (resources/js/reveal-errors.js).
--}}
<section
    x-data="{ open: false }"
    x-on:reveal-error="open = true"
    aria-labelledby="{{ $id }}"
    class="rounded-2xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
>
    <h2 id="{{ $id }}">
        <button
            type="button"
            x-on:click="open = ! open"
            x-bind:aria-expanded="open"
            aria-expanded="false"
            aria-controls="{{ $id }}-panel"
            class="flex min-h-16 w-full items-center gap-3 rounded-2xl px-4 py-3 text-start transition hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:px-6 dark:hover:bg-zinc-800/60"
        >
            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300" aria-hidden="true">
                <flux:icon :name="$icon" variant="mini" />
            </span>
            <span class="min-w-0 flex-1 text-base font-semibold text-zinc-900 dark:text-white">{{ $title }}</span>
            <flux:icon.chevron-down variant="mini" class="shrink-0 text-zinc-500 transition dark:text-zinc-400" x-bind:class="open && 'rotate-180'" aria-hidden="true" />
        </button>
    </h2>

    <div id="{{ $id }}-panel" x-show="open" x-cloak {{ $attributes->class('border-t border-zinc-100 p-4 sm:p-6 dark:border-zinc-800') }}>
        @if ($subtitle)
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>
        @endif

        {{ $slot }}
    </div>
</section>
