<x-filament-panels::page>
    @php($missingCount = $this->missingCount())
    <x-filament::section>
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem">
            <x-filament::badge :color="$missingCount === 0 ? 'success' : 'warning'" size="lg">
                {{ $missingCount === 0 ? __('Tout est prêt') : trans_choice(':count point à régler|:count points à régler', $missingCount, ['count' => $missingCount]) }}
            </x-filament::badge>
            <p style="font-size: 0.875rem">{{ __('Contrôle des réglages de ce serveur. Aucune clé n\'est affichée.') }}</p>
        </div>
    </x-filament::section>

    <div style="display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 26rem), 1fr))">
        @foreach ($this->groups() as $group => $checks)
            <x-filament::section :heading="$group">
                <ul style="display: grid; gap: 0.875rem">
                    @foreach ($checks as $check)
                        <li style="display: flex; gap: 0.75rem; align-items: flex-start">
                            <x-filament::icon
                                :icon="$check->passes ? 'heroicon-m-check-circle' : ($check->isBlocking ? 'heroicon-m-x-circle' : 'heroicon-m-exclamation-circle')"
                                style="width: 1.25rem; height: 1.25rem; flex-shrink: 0; color: var(--{{ $check->passes ? 'success' : ($check->isBlocking ? 'danger' : 'warning') }}-600)"
                            />
                            <div style="min-width: 0">
                                <p style="font-weight: 600">
                                    {{ $check->label }}
                                    <span class="fi-sr-only">{{ $check->passes ? __('Fait') : __('À faire') }}</span>
                                </p>
                                @unless ($check->passes)
                                    <p style="font-size: 0.875rem; opacity: 0.8; overflow-wrap: anywhere">{{ $check->help }}</p>
                                @endunless
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
