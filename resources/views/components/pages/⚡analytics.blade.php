<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex w-full flex-col gap-6">

    <div>
        <flux:heading size="xl">
            {{ __('Analytics') }}
        </flux:heading>

        <flux:subheading>
            {{ __('Website and mobile app audience performance.') }}
        </flux:subheading>
    </div>

    <flux:separator />

    <livewire:dashboard.audience :detailed="true" lazy />

</div>
