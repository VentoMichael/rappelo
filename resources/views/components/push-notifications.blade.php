@props([
    'prompt' => false,
])

{{--
    Turns push notifications on or off for the device in use. With "prompt",
    it is a small invitation that shows only while they are off and can be
    dismissed. Logic: resources/js/push-notifications.js.
--}}
@php
    $isImpersonating = session()->has('impersonator_id');
    $settings = [
        'publicKey' => (string) config('webpush.vapid.public_key'),
        'urls' => ['device' => route('app.push.store'), 'test' => route('app.push.test')],
        'csrfToken' => csrf_token(),
        'messages' => [
            'sent' => __('Test envoyé : la notification arrive dans quelques secondes.'),
            'failed' => __('La notification n\'est pas partie. Désactivez puis réactivez les notifications sur cet appareil.'),
        ],
    ];
@endphp

@if ($prompt)
    @unless ($isImpersonating)
        <div
            {{ $attributes->class('flex flex-col gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4 sm:flex-row sm:items-center dark:border-brand-800 dark:bg-brand-950') }}
            x-data="pushNotifications(@js($settings))"
            x-show="! dismissed && ['off', 'install'].includes(status)"
            x-cloak
        >
            <flux:icon.bell-alert class="hidden size-6 shrink-0 text-brand-700 sm:block dark:text-brand-300" />
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-zinc-900 dark:text-white">{{ __('Ne ratez aucune demande') }}</p>
                <p x-show="status === 'off'" class="text-sm text-zinc-600 dark:text-zinc-300">{{ __('Recevez une notification sur cet appareil, même quand Rappelo est fermé.') }}</p>
                <p x-show="status === 'install'" class="text-sm text-zinc-600 dark:text-zinc-300">{{ __('Sur iPhone : touchez Partager, puis « Sur l\'écran d\'accueil ». Ouvrez ensuite Rappelo depuis cette icône pour activer les notifications.') }}</p>
                <p x-show="failed" role="alert" class="text-sm text-red-700 dark:text-red-400" x-text="feedback"></p>
            </div>
            <div class="flex items-center gap-2">
                <flux:button variant="primary" icon="bell" x-show="status === 'off'" x-on:click="enable" x-bind:disabled="busy" class="max-sm:flex-1">{{ __('Activer') }}</flux:button>
                <flux:button variant="ghost" x-on:click="dismiss">{{ __('Plus tard') }}</flux:button>
            </div>
        </div>
    @endunless
@else
    <div {{ $attributes->class('space-y-3') }} x-data="pushNotifications(@js($settings))">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-sm font-medium text-zinc-800 dark:text-white">{{ __('Notifications sur cet appareil') }}</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Elles s\'affichent même quand Rappelo est fermé. À activer sur chaque téléphone ou ordinateur.') }}</p>
            </div>
            <span x-show="status === 'on'" x-cloak class="shrink-0"><flux:badge size="sm" color="green" icon="check">{{ __('Activées') }}</flux:badge></span>
        </div>

        @if ($isImpersonating)
            <p class="text-sm text-amber-700 dark:text-amber-400">{{ __('Indisponible quand vous êtes connecté à la place d\'un artisan.') }}</p>
        @else
            <div x-show="status === 'off'" x-cloak>
                <flux:button variant="primary" icon="bell" x-on:click="enable" x-bind:disabled="busy" class="w-full sm:w-auto">{{ __('Activer les notifications') }}</flux:button>
            </div>
            <div x-show="status === 'on'" x-cloak class="flex flex-wrap gap-2">
                <flux:button icon="paper-airplane" x-on:click="test" x-bind:disabled="busy">{{ __('Envoyer un test') }}</flux:button>
                <flux:button variant="ghost" x-on:click="disable" x-bind:disabled="busy">{{ __('Désactiver') }}</flux:button>
            </div>
            <p x-show="status === 'install'" x-cloak class="rounded-lg bg-zinc-100 p-3 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ __('Sur iPhone : touchez Partager, puis « Sur l\'écran d\'accueil ». Ouvrez ensuite Rappelo depuis cette icône pour activer les notifications.') }}</p>
            <p x-show="status === 'denied'" x-cloak class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">{{ __('Les notifications sont bloquées pour ce site. Autorisez-les avec l\'icône à gauche de l\'adresse, puis rechargez la page.') }}</p>
            <p x-show="status === 'unavailable'" x-cloak class="rounded-lg bg-zinc-100 p-3 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ __('Ce navigateur ne permet pas les notifications ici. Essayez avec Chrome, Edge ou Firefox, à une adresse en https.') }}</p>
            <p x-show="feedback" x-cloak role="status" class="text-sm" x-bind:class="failed ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400'" x-text="feedback"></p>
        @endif
    </div>
@endif
