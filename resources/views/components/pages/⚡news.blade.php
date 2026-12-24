<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl">{{ __('News & announcements') }}</flux:heading>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button icon="folder"
                :href="route('news-categories')" wire:navigate>
                {{ __('Categories') }}
            </flux:button>
            <flux:button icon="tag"
                :href="route('news-tags')" wire:navigate>
                {{ __('Tags') }}
            </flux:button>

            <flux:button icon="plus" variant="primary"
                :href="route('news.create')" wire:navigate>
                {{ __('New article') }}
            </flux:button>
        </div>
    </div>

    <flux:separator />

    <flux:input icon="magnifying-glass"
        :placeholder="__('Search')" disabled />

    <div class="rounded-xl border border-dashed
        border-zinc-300 dark:border-zinc-700 p-12 text-center">

        <flux:icon.newspaper class="mx-auto mb-4 size-8 text-zinc-400" />

        <flux:heading size="lg">
            {{ __('Coming soon') }}
        </flux:heading>

        <flux:text>
            {{ __('This section is under development.') }}
        </flux:text>
    </div>
</div>
