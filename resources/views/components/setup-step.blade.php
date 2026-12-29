@props([
    'number',
    'id',
    'title',
    'subtitle' => null,
    'done' => false,
])

{{-- One step of "Mise en route": its number turns into a check mark once done. --}}
<x-card :aria-labelledby="$id">
    <div class="flex items-start gap-3">
        <span @class([
            'flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold text-white',
            'bg-green-700' => $done,
            'bg-brand-600' => ! $done,
        ])>
            @if ($done)
                <flux:icon.check variant="micro" />
                <span class="sr-only">{{ __('Fait') }}</span>
            @else
                <span aria-hidden="true">{{ $number }}</span>
            @endif
        </span>
        <x-section-title :id="$id" :title="$title" :subtitle="$subtitle" />
    </div>
    @if ($slot->hasActualContent())
        <div class="mt-4 sm:ms-11">{{ $slot }}</div>
    @endif
</x-card>
