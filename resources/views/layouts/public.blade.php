@props(['title' => null, 'embedded' => false])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="robots" content="noindex" />
        <title>{{ filled($title) ? $title.' – Rappelo' : 'Rappelo' }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body @class(['min-h-screen text-zinc-900 antialiased', 'bg-zinc-100' => ! $embedded, 'bg-white' => $embedded])>
        <main @class(['mx-auto w-full max-w-xl', 'px-4 py-6 sm:py-10' => ! $embedded, 'p-3' => $embedded])>
            <nav class="mb-3 flex justify-end gap-1 text-xs" aria-label="{{ __('Langue') }}">
                @foreach (\App\Support\Locales::SUPPORTED as $code => $language)
                    <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" hreflang="{{ $code }}" lang="{{ $code }}" title="{{ $language }}"
                       @class(['rounded px-2 py-1 font-semibold uppercase', 'bg-brand-600 text-white' => app()->getLocale() === $code, 'text-zinc-500 hover:text-brand-700' => app()->getLocale() !== $code])>{{ $code }}</a>
                @endforeach
            </nav>
            {{ $slot }}

            <p class="mt-8 text-center text-xs text-zinc-500">
                {!! __('Rappelo n\'est pas un service d\'urgence. Danger immédiat : :number.', ['number' => '<a href="tel:112" class="font-semibold underline">112</a>']) !!}
            </p>
        </main>

        @if ($embedded)
            <script>
                (function () {
                    function sendHeight() {
                        window.parent.postMessage({ rappelo: 'height', height: document.documentElement.scrollHeight }, '*');
                    }
                    window.addEventListener('load', sendHeight);
                    new ResizeObserver(sendHeight).observe(document.body);
                })();
            </script>
        @endif
    </body>
</html>
