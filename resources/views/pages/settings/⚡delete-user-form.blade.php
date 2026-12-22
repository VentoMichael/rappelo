<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="mt-10 space-y-4 rounded-xl border border-red-200 bg-red-50/50 p-4 dark:border-red-500/30 dark:bg-red-500/5">
    <div>
        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ __('Delete account') }}</h3>
        <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Delete your account and all of its resources') }}</p>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <flux:button variant="danger" icon="trash" class="w-full sm:w-auto" data-test="delete-user-button">
            {{ __('Delete account') }}
        </flux:button>
    </flux:modal.trigger>

    <livewire:pages::settings.delete-user-modal />
</section>
