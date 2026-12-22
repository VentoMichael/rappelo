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

        <p class="flex items-start gap-1.5 text-sm text-zinc-500 dark:text-zinc-400">
            <flux:icon.information-circle variant="micro" class="mt-0.5 shrink-0" />
            {{ __('Pensez à regarder dans vos courriers indésirables.') }}
        </p>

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
