@props([
    'title',
    'subtitle' => null,
    'back' => null,
    'backLabel' => null,
])

{{--
    Page title block used at the top of every artisan page.
    Optional: a back link, a subtitle, and actions on the right (default slot).
--}}
<header {{ $attributes->class('flex flex-col gap-3') }}>
    @if ($back)
        <a href="{{ $back }}" wire:navigate class="-my-2.5 inline-flex min-h-11 w-fit items-center gap-1 rounded-md text-sm font-medium text-zinc-500 hover:text-zinc-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 dark:text-zinc-400 dark:hover:text-white">
            <flux:icon.chevron-left variant="micro" />
            {{ $backLabel ?? __('Retour') }}
        </a>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
        <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900 sm:text-[1.75rem] dark:text-white">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>
            @endif
            {{ $meta ?? '' }}
        </div>

        @if ($slot->isNotEmpty())
            <div class="flex shrink-0 items-center gap-2">
                {{ $slot }}
            </div>
        @endif
    </div>
</header>
