<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex w-full flex-col gap-6">
    <div class="flex items-center justify-between gap-4">
        <flux:heading size="xl">
            {{ __('Pages') }}
        </flux:heading>

        <flux:button variant="primary" icon="plus"
            :href="route('pages.create')" wire:navigate>
            {{ __('New page') }}
        </flux:button>
    </div>

    <flux:separator />

    <flux:input icon="magnifying-glass"
        :placeholder="__('Search')" disabled />

    <flux:card class="py-12 text-center">
        <flux:icon.document-text
            class="mx-auto mb-4 size-8 text-zinc-400" />
        <flux:heading>{{ __('No pages yet') }}</flux:heading>
    </flux:card>
</div>
