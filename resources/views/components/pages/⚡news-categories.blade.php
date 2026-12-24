<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex w-full flex-col gap-6">

    <div>
        <flux:button variant="ghost" icon="arrow-left"
            :href="route('news')" wire:navigate>
            {{ __('Back to news') }}
        </flux:button>
    </div>

    <div class="flex items-center justify-between">
        <flux:heading size="xl">{{ __('News categories') }}</flux:heading>
        <flux:button icon="plus" variant="primary" disabled>
            {{ __('Create') }}
        </flux:button>
    </div>

    <flux:separator />

    <flux:input icon="magnifying-glass"
        :placeholder="__('Search')" disabled />

    <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
        <flux:icon.folder class="mx-auto mb-4 size-8 text-zinc-400" />
        <flux:heading size="lg">{{ __('Coming soon') }}</flux:heading>
        <flux:text>{{ __('This section is under development.') }}</flux:text>
    </div>
</div>
