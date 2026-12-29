@props(['value'])

@if (filled($value))<a href="mailto:{{ $value }}">{{ $value }}</a>@else<x-legal-value :value="null" />@endif
