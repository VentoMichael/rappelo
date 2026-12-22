<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-100 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-white">
        <div class="flex min-h-dvh flex-col px-4 py-4 sm:px-6">
            <div class="flex justify-end">
                @include('public.language-switcher', ['onDark' => false])
            </div>

            <main class="flex flex-1 flex-col items-center justify-center gap-6 py-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 rounded-lg text-xl font-semibold text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600 dark:text-white" wire:navigate>
                    <span class="flex size-10 items-center justify-center rounded-xl bg-brand-900 text-white dark:bg-brand-600">
                        <x-app-logo-icon class="size-6" />
                    </span>
                    Rappelo
                </a>

                <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
                    {{ $slot }}
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
