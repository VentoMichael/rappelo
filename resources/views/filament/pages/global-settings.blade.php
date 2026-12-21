<x-filament-panels::page>
    <x-filament::section :heading="__('Envoi des SMS')">
        @if ($this->smsEnabled())
            <x-filament::badge color="success">{{ __('Actifs') }}</x-filament::badge>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Les SMS partent normalement. En cas d\'abus ou de facture anormale chez l\'opérateur, coupez-les ici : les artisans reçoivent toujours leurs demandes par e-mail.') }}
            </p>
        @else
            <x-filament::badge color="danger">{{ __('Coupés') }}</x-filament::badge>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Aucun SMS ne part. Les appels manqués restent enregistrés et les e-mails continuent.') }}
            </p>
        @endif
    </x-filament::section>

    <x-filament::section :heading="__('Plafond global')">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            @if ($this->dailyCap() === null)
                {{ __('Aucun plafond global : seul le plafond de chaque artisan s\'applique.') }}
            @else
                {{ __(':count SMS maximum par artisan et par jour.', ['count' => $this->dailyCap()]) }}
            @endif
        </p>
    </x-filament::section>
</x-filament-panels::page>
