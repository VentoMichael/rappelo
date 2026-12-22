<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Update the appearance settings for your account')">
        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance" class="w-full" :aria-label="__('Appearance')">
            <flux:radio value="light" icon="sun" class="max-sm:px-2!">{{ __('Light') }}</flux:radio>
            <flux:radio value="dark" icon="moon" class="max-sm:px-2!">{{ __('Dark') }}</flux:radio>
            <flux:radio value="system" icon="computer-desktop" class="max-sm:px-2!">{{ __('System') }}</flux:radio>
        </flux:radio.group>
    </x-pages::settings.layout>
</section>
