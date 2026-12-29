<x-layouts::auth :title="__('Email verification')">
    <div class="flex flex-col gap-6">
        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-600 ring-8 ring-brand-50/50 dark:bg-brand-950 dark:text-brand-300 dark:ring-brand-950/50" aria-hidden="true">
            <flux:icon.envelope-open class="size-7" />
        </span>

        <x-auth-header
            :title="__('Verify your email address')"
            :description="__('Please verify your email address by clicking on the link we just emailed to you.')"
        />

        @if (session('status') == 'verification-link-sent')
            <div class="flex gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-900 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-200" role="status">
                <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-green-600 dark:text-green-400" />
                <p>{{ __('A new verification link has been sent to the email address you provided during registration.') }}</p>
            </div>
        @endif

        <p class="rounded-xl bg-zinc-100 px-4 py-3 text-center font-semibold break-all text-zinc-900 dark:bg-zinc-800 dark:text-white">{{ auth()->user()->email }}</p>

        <p class="flex items-start gap-1.5 text-sm text-zinc-500 dark:text-zinc-400">
            <flux:icon.information-circle variant="micro" class="mt-0.5 shrink-0" />
            {{ __('Pensez à regarder dans vos courriers indésirables.') }}
        </p>

        <details class="group rounded-xl border border-zinc-200 dark:border-zinc-700" @if ($errors->isNotEmpty()) open @endif>
            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-4 text-sm font-medium text-zinc-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 dark:text-zinc-200">
                {{ __('Ce n\'est pas la bonne adresse ?') }}
                <flux:icon.chevron-down variant="mini" class="shrink-0 text-zinc-500 transition group-open:rotate-180 dark:text-zinc-400" />
            </summary>
            <form method="POST" action="{{ route('email.correct') }}" class="space-y-4 border-t border-zinc-100 p-4 dark:border-zinc-800">
                @csrf
                @method('PUT')
                <flux:input name="email" type="email" :value="old('email', auth()->user()->email)" :label="__('La bonne adresse e-mail')" autocomplete="email" required />
                <flux:input name="current_password" type="password" :label="__('Mot de passe actuel')" autocomplete="current-password" viewable required />
                <flux:button type="submit" class="h-12! w-full">{{ __('Corriger et renvoyer l\'e-mail') }}</flux:button>
            </form>
        </details>

        <div class="flex flex-col gap-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <flux:button type="submit" variant="primary" class="h-12 w-full text-base">
                    {{ __('Resend verification email') }}
                </flux:button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button variant="ghost" type="submit" class="w-full cursor-pointer text-sm" data-test="logout-button">
                    {{ __('Log out') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
