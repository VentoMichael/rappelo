<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ $title }} – Rappelo</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <meta name="theme-color" content="#1b3a5c">
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased">
        <header class="border-b border-zinc-200">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
                <a href="{{ route('home', ['lang' => app()->getLocale()]) }}" class="flex min-h-11 items-center gap-2 font-semibold text-brand-900">
                    <span class="flex size-8 items-center justify-center rounded-md bg-brand-900 text-white"><x-app-logo-icon class="size-5" /></span>
                    Rappelo
                </a>
                @include('public.language-switcher', ['onDark' => false])
            </div>
        </header>

        <main class="mx-auto max-w-3xl px-4 py-8 sm:py-12">
            <nav aria-label="{{ __('Informations légales') }}" class="mb-8 flex flex-wrap gap-2 text-sm">
                @foreach (['legal.terms' => __('Conditions'), 'legal.privacy' => __('Confidentialité'), 'legal.notice' => __('Mentions légales')] as $route => $label)
                    <a href="{{ route($route, ['lang' => app()->getLocale()]) }}" @if (request()->routeIs($route)) aria-current="page" @endif
                       @class(['inline-flex min-h-11 items-center rounded-full px-4 font-medium', 'bg-brand-600 text-white' => request()->routeIs($route), 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' => ! request()->routeIs($route)])>{{ $label }}</a>
                @endforeach
            </nav>

            <h1 class="text-3xl font-bold tracking-tight text-brand-900">{{ $title }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Dernière mise à jour : :date', ['date' => $updatedAt->translatedFormat('j F Y')]) }}</p>

            <div class="mt-8 space-y-4 leading-relaxed text-zinc-700 [&_a]:font-medium [&_a]:text-brand-700 [&_a]:underline [&_a]:underline-offset-2 [&_h2]:scroll-mt-6 [&_h2]:pt-6 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-brand-900 [&_h3]:pt-2 [&_h3]:font-semibold [&_h3]:text-zinc-900 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:ps-5">
                @include($content)
            </div>
        </main>
    </body>
</html>
