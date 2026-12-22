<?php

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Illuminate\Support\Arr;
use App\Support\Locales;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use PasswordValidationRules, ProfileValidationRules;

    public string $name = '';
    public string $email = '';
    public string $locale = '';
    public string $currentPassword = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->locale = Auth::user()->preferredLocale();
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        // The address receives login and password links: a borrowed session must not be enough to change it.
        $changesEmail = $this->email !== $user->email;

        $validated = $this->validate([
            ...$this->profileRules($user->id),
            'locale' => ['required', Rule::in(Locales::codes())],
            'currentPassword' => $changesEmail ? $this->currentPasswordRules() : ['nullable'],
        ], attributes: ['currentPassword' => mb_strtolower(__('Mot de passe actuel'))]);

        $this->reset('currentPassword');
        $user->fill(Arr::except($validated, 'currentPassword'));
        $languageChanged = $user->isDirty('locale');

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($languageChanged) {
            $this->redirect(route('profile.edit'), navigate: false);

            return;
        }

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<section class="w-full">
    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div class="mt-3 rounded-lg bg-amber-50 p-3 dark:bg-amber-500/10">
                        <flux:text>
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            <div x-data x-show="$wire.email.toLowerCase() !== {{ Js::from(Auth::user()->email) }}" x-cloak>
                <flux:input wire:model="currentPassword" :label="__('Mot de passe actuel')" :description="__('Demandé pour changer d\'adresse e-mail. Vous n\'en avez pas ? Déconnectez-vous, puis choisissez « Mot de passe oublié ».')" type="password" autocomplete="current-password" viewable />
            </div>

            <flux:select wire:model="locale" :label="__('Langue de l\'interface')">
                @foreach (Locales::SUPPORTED as $code => $language)
                    <flux:select.option :value="$code">{{ $language }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:button variant="primary" type="submit" class="w-full sm:w-auto" data-test="update-profile-button">
                {{ __('Save') }}
            </flux:button>
        </form>

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>
