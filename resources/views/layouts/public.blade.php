@props(['title' => null, 'embedded' => false, 'header' => null])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="robots" content="noindex" />
        <meta name="theme-color" content="#1b3a5c">
        <title>{{ filled($title) ? $title.' – Rappelo' : 'Rappelo' }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body @class(['min-h-screen text-zinc-900 antialiased', 'bg-zinc-100' => ! $embedded, 'bg-white' => $embedded])>
        @if ($header && ! $embedded)
            <div class="bg-brand-900 text-white">
                <div class="mx-auto w-full max-w-xl px-4 pt-3 pb-6 sm:pt-5 sm:pb-8">
                    <div class="mb-4 flex justify-end">
                        @include('public.language-switcher', ['onDark' => true])
                    </div>
                    {{ $header }}
                </div>
            </div>
        @endif

        <main @class(['mx-auto w-full max-w-xl', 'px-4 py-5 sm:py-8' => ! $embedded, 'p-3' => $embedded])>
            @if (! $header || $embedded)
                <div class="mb-3 flex justify-end">
                    @include('public.language-switcher', ['onDark' => false])
                </div>
            @endif

            {{ $slot }}

            <p class="mt-8 text-center text-xs leading-relaxed text-zinc-500">
                {!! __('Rappelo n\'est pas un service d\'urgence. Danger immédiat : :number.', ['number' => '<a href="tel:112" class="font-semibold underline">112</a>']) !!}
            </p>
            <p class="mt-2 text-center text-xs text-zinc-500">
                <a href="{{ route('legal.privacy', ['lang' => app()->getLocale()]) }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Confidentialité') }}</a> ·
                <a href="{{ route('legal.notice', ['lang' => app()->getLocale()]) }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Mentions légales') }}</a>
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
