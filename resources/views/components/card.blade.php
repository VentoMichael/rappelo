@props([
    'as' => 'section',
    'padding' => 'p-4 sm:p-6',
])

{{-- The white block that holds one subject. Give it aria-labelledby when it has a title. --}}
<{{ $as }} {{ $attributes->class(['rounded-2xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900', $padding]) }}>
    {{ $slot }}
</{{ $as }}>
