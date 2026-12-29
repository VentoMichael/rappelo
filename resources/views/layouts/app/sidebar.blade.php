<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    @php
        $company = auth()->user()->company;
        $openLeads = $company?->openLeadsCount() ?? 0;
    @endphp
    <body class="min-h-screen bg-zinc-100 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('app.leads') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @if ($company)
                    <flux:sidebar.group :heading="$company->name" class="grid">
                        @if ($company->setup_completed_at === null && $company->isOperational())
                            <flux:sidebar.item icon="rocket-launch" :href="route('app.start')" :current="request()->routeIs('app.start')" wire:navigate>
                                {{ __('Mise en route') }}
                            </flux:sidebar.item>
                        @endif
                        <flux:sidebar.item icon="inbox" :href="route('app.leads')" :current="request()->routeIs('app.leads*')" :badge="$openLeads > 0 ? $openLeads : null" badge:color="red" wire:navigate>
                            {{ __('Demandes') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="calendar-days" :href="route('app.agenda')" :current="request()->routeIs('app.agenda*')" wire:navigate>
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
                        <flux:sidebar.item icon="beaker" :href="route('app.testing')" :current="request()->routeIs('app.testing')" wire:navigate>
                            {{ __('Tester Rappelo') }}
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

        <!-- Mobile header -->
        <flux:header class="sticky top-0 z-30 border-b border-zinc-200 bg-white/95 backdrop-blur lg:hidden dark:border-zinc-800 dark:bg-zinc-900/95">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" :aria-label="__('Ouvrir le menu')" />

            <a href="{{ route('app.leads') }}" wire:navigate class="ms-2 flex min-w-0 items-center gap-2">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-brand-900 text-white">
                    <x-app-logo-icon class="size-4 text-white" />
                </span>
                <span class="truncate text-sm font-semibold">{{ $company?->name ?? config('app.name') }}</span>
            </a>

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

        {{ $slot }}

        @if ($company)
            <x-app.bottom-nav :open-leads="$openLeads" />
        @endif

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
