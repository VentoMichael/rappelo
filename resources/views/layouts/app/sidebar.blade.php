<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('app.leads') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @if (auth()->user()->company)
                    <flux:sidebar.group :heading="auth()->user()->company->name" class="grid">
                        <flux:sidebar.item icon="inbox" :href="route('app.leads')" :current="request()->routeIs('app.leads*')" wire:navigate>
                            {{ __('Demandes') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="calendar-days" :href="route('app.agenda')" :current="request()->routeIs('app.agenda')" wire:navigate>
                            {{ __('Agenda') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="users" :href="route('app.customers')" :current="request()->routeIs('app.customers*')" wire:navigate>
                            {{ __('Clients') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Configuration')" class="grid">
                        <flux:sidebar.item icon="qr-code" :href="route('app.integration')" :current="request()->routeIs('app.integration')" wire:navigate>
                            {{ __('Intégration') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="adjustments-horizontal" :href="route('app.settings')" :current="request()->routeIs('app.settings')" wire:navigate>
                            {{ __('Réglages') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="credit-card" :href="route('app.subscription')" :current="request()->routeIs('app.subscription')" wire:navigate>
                            {{ __('Abonnement') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        @if (session()->has('impersonator_id'))
            <div class="fixed inset-x-0 bottom-0 z-50 flex items-center justify-center gap-3 bg-amber-500 px-4 py-2 text-sm font-medium text-white">
                <span>{{ __('Vous êtes connecté en tant que :name.', ['name' => auth()->user()->name]) }}</span>
                <form method="POST" action="{{ route('impersonation.stop') }}">
                    @csrf
                    <button type="submit" class="rounded bg-white/20 px-3 py-1 hover:bg-white/30">{{ __('Revenir à l\'admin') }}</button>
                </form>
            </div>
        @endif

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
