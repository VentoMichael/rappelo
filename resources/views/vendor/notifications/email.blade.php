@php
    $company ??= null;
    $tone ??= $level === 'error' ? 'danger' : 'brand';
    $brand = $company->name ?? config('app.name');
    // "Rendez-vous confirmé – Plomberie Dupont" and "Rappelo : votre essai…" repeat the name shown just above.
    $headline ??= Str::ucfirst(Str::of($subject ?? $greeting ?? $brand)->chopStart(config('app.name').' : ')->chopEnd(' – '.$brand)->value());
@endphp
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')" :$tone :$brand>
{{ $headline }}
</x-mail::header>
</x-slot:header>

@if (! empty($greeting))
{{ $greeting }}

@endif
@foreach ($introLines as $line)
{{ $line }}

@endforeach
@if (! empty($highlight) || ! empty($dialCode))
<x-mail::highlight :$tone>
@isset($dialCode)
{!! strtr(e($dialCode), ['*' => '&#42;', '#' => '&#35;']) !!}

@endisset
@foreach ($highlight ?? [] as $line)
{{ $line }}

@endforeach
</x-mail::highlight>
@endif
@isset($actionText)
<x-mail::button :url="$actionUrl" :color="$tone === 'danger' ? 'error' : 'primary'">
{{ $actionText }}
</x-mail::button>
@endisset
@foreach ($outroLines as $line)
{{ $line }}

@endforeach


@if (! empty($salutation))
{{ $salutation }}
@else
{{ __('L\'équipe :name', ['name' => config('app.name')]) }}
@endif

@isset($actionText)
<x-slot:subcopy>
<x-mail::subcopy>
@lang(
    "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\n".
    'into your web browser:',
    [
        'actionText' => $actionText,
    ]
) <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
@if ($company)
{{ __(':company · :phone', ['company' => $company->name, 'phone' => $company->formattedPhone()]) }}

{{ __('Message envoyé par :name pour :company.', ['name' => config('app.name'), 'company' => $company->name]) }}
@else
{{ __(':name : vos appels manqués deviennent des rendez-vous.', ['name' => config('app.name')]) }}
@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
