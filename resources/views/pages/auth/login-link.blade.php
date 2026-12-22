<x-layouts::auth :title="__('Recevoir un lien de connexion')">
    <div class="flex flex-col gap-6">
        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-600 ring-8 ring-brand-50/50 dark:bg-brand-950 dark:text-brand-300 dark:ring-brand-950/50" aria-hidden="true">
            <flux:icon.envelope class="size-7" />
        </span>

        <x-auth-header :title="__('Connexion sans mot de passe')" :description="__('Indiquez votre adresse e-mail : nous vous envoyons un lien pour ouvrir votre espace.')" />

        @if (session('status'))
            <div class="flex gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-200" role="status">
                <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-green-600 dark:text-green-400" />
                <div>
                    <p class="font-medium">{{ session('status') }}</p>
                    <p class="mt-1 text-green-800 dark:text-green-300">{{ __('Pensez à regarder dans vos courriers indésirables.') }}</p>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('login-link.store') }}" class="flex flex-col gap-5">
            @csrf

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

            <flux:button variant="primary" type="submit" icon="paper-airplane" class="h-12 w-full text-base">
                {{ __('Recevoir mon lien') }}
            </flux:button>

            <p class="flex items-start gap-1.5 text-sm text-zinc-500 dark:text-zinc-400">
                <flux:icon.clock variant="micro" class="mt-0.5 shrink-0" />
                {{ __('Ce lien vous connecte directement, sans mot de passe. Il expire dans :hours heures.', ['hours' => config('rappelo.magic_link_hours')]) }}
            </p>
        </form>

        <div class="border-t border-zinc-100 pt-5 text-center text-sm dark:border-zinc-800">
            <flux:link :href="route('login')" wire:navigate class="inline-flex items-center gap-1.5 font-medium">
                <flux:icon.arrow-left variant="micro" />
                {{ __('Se connecter avec un mot de passe') }}
            </flux:link>
        </div>
    </div>
</x-layouts::auth>
