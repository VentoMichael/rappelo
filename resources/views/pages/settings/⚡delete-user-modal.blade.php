<?php

use App\Actions\Users\DeleteAccount;
use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use App\Services\Billing\BillingFailed;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout, DeleteAccount $deleteAccount): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        try {
            // A fresh copy: signing out saves the signed-in one, which would bring it back.
            $deleteAccount->handle(Auth::user()->fresh());
        } catch (BillingFailed $exception) {
            report($exception);
            $this->addError('password', __('Votre abonnement n\'a pas pu être arrêté : rien n\'a été supprimé. Réessayez dans quelques minutes.'));

            return;
        }

        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="w-full max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

            <flux:subheading class="mt-2">
                {{ __('Votre abonnement s\'arrête tout de suite, sans remboursement, et votre formulaire se ferme. Les données de vos clients sont effacées dans les :days jours ; seules vos factures sont conservées. Entrez votre mot de passe pour confirmer.', ['days' => config('rappelo.cancelled_retention_days')]) }}
            </flux:subheading>
        </div>

        <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <flux:modal.close>
                <flux:button variant="filled" class="w-full sm:w-auto">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" class="w-full sm:w-auto" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </div>
    </form>
</flux:modal>
