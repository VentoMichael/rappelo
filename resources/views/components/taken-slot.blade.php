@props(['label'])

{{-- A proposed time another client has chosen meanwhile: shown, but not selectable. --}}
<div {{ $attributes->class('flex min-h-16 items-center gap-3 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-zinc-500') }}>
    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-400" aria-hidden="true">
        <flux:icon.calendar-days variant="mini" />
    </span>
    <s class="min-w-0 flex-1 text-base">{{ $label }}</s>
    <span class="shrink-0 text-sm font-medium text-zinc-600">{{ __('Déjà pris') }}</span>
</div>
