@props(['withContact' => false])

<nav aria-label="{{ __('Informations légales') }}" {{ $attributes->class(['flex flex-wrap items-center gap-x-4', 'justify-center' => ! $withContact]) }}>
    @foreach (['legal.terms' => __('Conditions'), 'legal.privacy' => __('Confidentialité'), 'legal.notice' => __('Mentions légales')] as $route => $label)
        <a href="{{ route($route) }}" class="inline-flex min-h-11 items-center px-1 underline-offset-2 hover:underline md:min-h-8">{{ $label }}</a>
    @endforeach
    @if ($withContact && filled(config('rappelo.peppol.seller.email')))
        <a href="mailto:{{ config('rappelo.peppol.seller.email') }}" class="inline-flex min-h-11 items-center px-1 underline-offset-2 hover:underline md:min-h-8">{{ __('Contact') }}</a>
    @endif
</nav>
