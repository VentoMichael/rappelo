@props([
    'time',
    'chosen' => false,
])

{{--
    A free time the artisan picks in one tap. The action comes from the page (wire:click).
--}}
<button
    type="button"
    aria-pressed="{{ $chosen ? 'true' : 'false' }}"
    {{ $attributes->class([
        'flex min-h-14 items-center justify-between gap-2 rounded-xl border px-3 py-2 text-start transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
        'border-brand-600 bg-brand-50 text-brand-900 dark:bg-brand-950 dark:text-brand-100' => $chosen,
        'border-zinc-200 bg-white hover:border-brand-400 hover:bg-brand-50/50 disabled:opacity-50 dark:border-zinc-700 dark:bg-zinc-900' => ! $chosen,
    ]) }}
>
    <span>
        <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ ucfirst($time->translatedFormat('D j M')) }}</span>
        <span class="block font-semibold tabular-nums">{{ \App\Support\ClockTime::format($time) }}</span>
    </span>
    @if ($chosen)
        <flux:icon.check-circle variant="solid" class="size-5 text-brand-600" />
    @endif
</button>
