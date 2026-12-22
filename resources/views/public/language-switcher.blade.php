@php($onDark ??= false)
<nav aria-label="{{ __('Langue') }}">
    <ul @class([
        'inline-flex gap-0.5 rounded-full p-0.5 text-xs',
        'bg-white/10' => $onDark,
        'bg-zinc-200/70 dark:bg-zinc-800' => ! $onDark,
    ])>
        @foreach (\App\Support\Locales::SUPPORTED as $code => $language)
            @php($isCurrent = app()->getLocale() === $code)
            <li>
                <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" hreflang="{{ $code }}" lang="{{ $code }}" title="{{ $language }}"
                   @if ($isCurrent) aria-current="true" @endif
                   @class([
                       'inline-flex min-h-8 min-w-9 items-center justify-center rounded-full px-2.5 font-semibold uppercase transition focus-visible:outline-2 focus-visible:outline-offset-2',
                       'focus-visible:outline-white' => $onDark,
                       'focus-visible:outline-brand-600' => ! $onDark,
                       'bg-white text-brand-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $isCurrent && ! $onDark,
                       'bg-white text-brand-900 shadow-sm' => $isCurrent && $onDark,
                       'text-brand-100 hover:text-white' => ! $isCurrent && $onDark,
                       'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' => ! $isCurrent && ! $onDark,
                   ])>
                    <span class="sr-only">{{ $language }}</span>
                    <span aria-hidden="true">{{ $code }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
