<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Log in to your account')" :description="__('Retrouvez vos demandes et vos rendez-vous.')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <div class="-mb-6">
            <x-passkey-verify />
        </div>

        <!-- Passwordless: a link by e-mail -->
        <a href="{{ route('login-link.create') }}" wire:navigate
           class="group flex items-center gap-3 rounded-xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300 hover:bg-brand-100/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 dark:border-brand-800 dark:bg-brand-950 dark:hover:bg-brand-900">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white text-brand-600 shadow-xs ring-1 ring-brand-100 dark:bg-brand-900 dark:text-brand-200 dark:ring-brand-800" aria-hidden="true">
                <flux:icon.envelope />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block font-semibold text-brand-900 dark:text-white">{{ __('Recevoir un lien de connexion par e-mail') }}</span>
                <span class="mt-0.5 block text-sm text-brand-800/80 dark:text-brand-200">{{ __('Pas de mot de passe à retenir : un clic dans l\'e-mail suffit.') }}</span>
            </span>
            <flux:icon.chevron-right variant="mini" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5 dark:text-brand-300" />
        </a>

        <div class="relative -my-1" aria-hidden="true">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-zinc-200 dark:border-zinc-700"></div>
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-white px-2 text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">{{ __('Ou avec votre mot de passe') }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <flux:button variant="primary" type="submit" class="h-12 w-full text-base" data-test="login-button">
                {{ __('Log in') }}
            </flux:button>
        </form>

        <div class="border-t border-zinc-100 pt-5 text-center text-sm text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
            <span>{{ __('Don\'t have an account?') }}</span>
            <flux:link :href="route('register')" wire:navigate class="font-semibold">{{ __('Essayer gratuitement') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
