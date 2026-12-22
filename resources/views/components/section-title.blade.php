@props([
    'title',
    'subtitle' => null,
])

{{-- Title of a card. Its id goes in the card's aria-labelledby. --}}
@if ($subtitle)
    <div>
        <h2 {{ $attributes->class('text-base font-semibold text-zinc-900 dark:text-white') }}>{{ $title }}</h2>
        <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>
    </div>
@else
    <h2 {{ $attributes->class('text-base font-semibold text-zinc-900 dark:text-white') }}>{{ $title }}</h2>
@endif
