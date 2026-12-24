<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Podcasts</flux:heading>
        <flux:subheading>
            Manage podcast episodes and recordings.
        </flux:subheading>
    </div>

    <flux:separator />

    <div class="flex min-h-64 flex-col items-center justify-center
                gap-3 rounded-xl border border-dashed
                border-zinc-300 dark:border-zinc-700">

        <flux:icon.musical-note class="size-8 text-zinc-400" />

        <flux:heading size="lg">
            Coming soon
        </flux:heading>

        <flux:text>
            This section is under development.
        </flux:text>
    </div>
</div>
