<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-100 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-white">
        <div class="grid min-h-dvh lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            {{-- Brand panel (desktop) --}}
            <aside class="relative hidden overflow-hidden bg-brand-900 text-white lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
                <div class="pointer-events-none absolute -top-32 -right-32 size-96 rounded-full bg-brand-700/40 blur-3xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-40 -left-24 size-96 rounded-full bg-brand-600/20 blur-3xl" aria-hidden="true"></div>

                <a href="{{ route('home') }}" class="relative flex w-fit items-center gap-2.5 rounded-lg text-lg font-semibold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-white text-brand-900">
                        <x-app-logo-icon class="size-5" />
                    </span>
                    Rappelo
                </a>

                <div class="relative max-w-md">
                    <h2 class="text-3xl leading-tight font-semibold tracking-tight xl:text-4xl">{{ __('Plus aucun appel raté, même sur chantier.') }}</h2>
                    <p class="mt-4 text-brand-100">{{ __('Quand vous ne pouvez pas décrocher, votre client reçoit tout de suite un SMS pour décrire sa demande, photos comprises.') }}</p>

                    <div class="mt-10 max-w-sm space-y-3 text-sm" aria-hidden="true">
                        <div class="mr-10 rounded-2xl rounded-tl-sm bg-white/95 p-3.5 text-zinc-800 shadow-lg">
                            {{ __('Demande envoyée ✓ Fuite sous l\'évier, 2 photos') }}
                        </div>
                        <div class="ml-10 rounded-2xl rounded-tr-sm bg-emerald-600 p-3.5 text-white shadow-lg">
                            {{ __('Rendez-vous confirmé mardi à 9h ✓') }}
                        </div>
                    </div>
                </div>

                <p class="relative flex items-center gap-2 text-sm text-brand-100">
                    <flux:icon.shield-check variant="mini" class="text-brand-200" />
                    {{ __('Sans carte bancaire. Sans engagement. Installé en 10 minutes.') }}
                </p>
            </aside>

            {{-- Form column --}}
            <div class="flex min-w-0 flex-col px-4 py-4 sm:px-6 lg:px-12">
                <div class="flex items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-lg font-semibold text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600 lg:invisible dark:text-white" wire:navigate>
                        <span class="flex size-8 items-center justify-center rounded-lg bg-brand-900 text-white dark:bg-brand-600">
                            <x-app-logo-icon class="size-5" />
                        </span>
                        Rappelo
                    </a>
                    @include('public.language-switcher', ['onDark' => false])
                </div>

                <main class="flex flex-1 items-center justify-center py-8 lg:py-12">
                    <div class="w-full max-w-md">
                        <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
                            {{ $slot }}
                        </div>
                    </div>
                </main>

                <div class="space-y-1 pb-2 text-center text-xs text-zinc-500 dark:text-zinc-400">
                    <x-legal-links />
                    <p>© {{ date('Y') }} Rappelo · {{ __('Fait en Belgique') }}</p>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
