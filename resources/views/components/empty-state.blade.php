@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

{{--
    Friendly placeholder for an empty list: an icon, one sentence, and
    optional actions (default slot) that tell the artisan what to do next.
--}}
<div {{ $attributes->class('flex flex-col items-center rounded-2xl border border-dashed border-zinc-300 bg-white/60 px-6 py-10 text-center dark:border-zinc-700 dark:bg-zinc-900/40') }}>
    <div class="flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-950 dark:text-brand-300">
        <flux:icon :name="$icon" class="size-6" />
    </div>
    <p class="mt-4 font-semibold text-zinc-900 dark:text-white">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
