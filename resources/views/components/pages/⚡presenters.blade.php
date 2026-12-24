<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">
                {{ __('Presenters') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Manage presenters, contributors and their profiles.') }}
            </flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus"
            :href="route('presenters.create')" wire:navigate>
            {{ __('Add presenter') }}
        </flux:button>
    </div>

    <flux:separator />

    <div class="flex min-h-64 flex-col items-center justify-center
                gap-3 rounded-xl border border-dashed
                border-zinc-300 dark:border-zinc-700">

        <flux:icon.microphone class="size-8 text-zinc-400" />

        <flux:heading size="lg">
            {{ __('Coming soon') }}
        </flux:heading>

        <flux:text>
            {{ __('This section is under development.') }}
        </flux:text>
    </div>
</div>
