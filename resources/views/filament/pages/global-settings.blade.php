<x-filament-panels::page>
    <x-filament::section heading="Envoi des SMS">
        @if ($this->smsEnabled())
            <x-filament::badge color="success">Actifs</x-filament::badge>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                Les SMS partent normalement. En cas d'abus ou de facture anormale chez l'opérateur, coupez-les ici : les artisans reçoivent toujours leurs demandes par e-mail.
            </p>
        @else
            <x-filament::badge color="danger">Coupés</x-filament::badge>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                Aucun SMS ne part. Les appels manqués restent enregistrés et les e-mails continuent.
            </p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Plafond global">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            @if ($this->dailyCap() === null)
                Aucun plafond global : seul le plafond de chaque artisan s'applique.
            @else
                {{ $this->dailyCap() }} SMS maximum par artisan et par jour.
            @endif
        </p>
    </x-filament::section>
</x-filament-panels::page>
