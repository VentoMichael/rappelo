<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
            @csrf
            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <!-- Company -->
            <flux:input
                name="company_name"
                :label="__('Nom de votre entreprise')"
                :value="old('company_name')"
                type="text"
                required
                autocomplete="organization"
                placeholder="Plomberie Dupont"
            />

            <!-- Trade -->
            <flux:select name="trade" :label="__('Votre métier')" required>
                @foreach (\App\Support\TradeTemplates::options() as $value => $label)
                    <flux:select.option :value="$value" :selected="old('trade', 'plombier') === $value">{{ __($label) }}</flux:select.option>
                @endforeach
            </flux:select>

            <!-- Mobile phone -->
            <flux:input
                name="phone"
                :label="__('Votre GSM')"
                :value="old('phone')"
                type="tel"
                required
                autocomplete="tel"
                placeholder="0470 12 34 56"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:field variant="inline">
                <flux:checkbox name="terms" id="terms" value="1" :checked="(bool) old('terms')" required />
                <flux:label for="terms" class="block! leading-relaxed">
                    {!! __('J\'accepte les :terms et j\'ai lu la :privacy.', [
                        'terms' => '<a href="'.route('legal.terms').'" target="_blank" class="font-medium underline underline-offset-2">'.e(__('conditions générales')).'</a>',
                        'privacy' => '<a href="'.route('legal.privacy').'" target="_blank" class="font-medium underline underline-offset-2">'.e(__('politique de confidentialité')).'</a>',
                    ]) !!}
                </flux:label>
                <flux:error name="terms" />
            </flux:field>

            <div>
                <flux:button type="submit" variant="primary" class="h-12 w-full text-base" data-test="register-user-button">
                    {{ __('Create account') }}
                </flux:button>
                <p class="mt-3 flex items-center justify-center gap-1.5 text-center text-xs text-zinc-500 lg:hidden dark:text-zinc-400">
                    <flux:icon.shield-check variant="micro" class="shrink-0" />
                    {{ __('Sans carte bancaire. Sans engagement. Installé en 10 minutes.') }}
                </p>
            </div>
        </form>

        <div class="border-t border-zinc-100 pt-5 text-center text-sm text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate class="font-semibold">{{ __('Log in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
