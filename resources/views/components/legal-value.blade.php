@props(['value'])

{{-- A company detail in the legal texts. A missing one is shown as such, never invented. --}}
@if (filled($value)){{ $value }}@else<mark class="rounded bg-amber-200 px-1 font-medium text-amber-950">{{ __('à compléter') }}</mark>@endif
