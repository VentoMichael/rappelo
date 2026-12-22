<x-layouts::auth :title="__('Forgot password')">
    <div class="flex flex-col gap-6">
        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-600 ring-8 ring-brand-50/50 dark:bg-brand-950 dark:text-brand-300 dark:ring-brand-950/50" aria-hidden="true">
            <flux:icon.key class="size-7" />
        </span>

        <x-auth-header :title="__('Forgot password')" :description="__('Enter your email to receive a password reset link')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                type="email"
                required
                autofocus
                placeholder="email@example.com"
            />

            <flux:button variant="primary" type="submit" class="h-12 w-full text-base" data-test="email-password-reset-link-button">
                {{ __('Email password reset link') }}
            </flux:button>
        </form>

        <!-- Passwordless alternative -->
        <a href="{{ route('login-link.create') }}" wire:navigate
           class="group flex items-center gap-3 rounded-xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300 hover:bg-brand-100/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 dark:border-brand-800 dark:bg-brand-950 dark:hover:bg-brand-900">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white text-brand-600 shadow-xs ring-1 ring-brand-100 dark:bg-brand-900 dark:text-brand-200 dark:ring-brand-800" aria-hidden="true">
                <flux:icon.envelope variant="mini" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold text-brand-900 dark:text-white">{{ __('Plus simple : recevez un lien de connexion') }}</span>
                <span class="mt-0.5 block text-sm text-brand-800/80 dark:text-brand-200">{{ __('Pas de mot de passe à retenir : un clic dans l\'e-mail suffit.') }}</span>
            </span>
            <flux:icon.chevron-right variant="mini" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5 dark:text-brand-300" />
        </a>

        <div class="border-t border-zinc-100 pt-5 text-center text-sm dark:border-zinc-800">
            <flux:link :href="route('login')" wire:navigate class="inline-flex items-center gap-1.5 font-medium">
                <flux:icon.arrow-left variant="micro" />
                {{ __('Retour à la connexion') }}
            </flux:link>
        </div>
    </div>
</x-layouts::auth>
