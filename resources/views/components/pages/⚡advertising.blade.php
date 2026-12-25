<?php

use Livewire\Component;

new class extends Component
{
    public function with(): array
    {
        return [
            'campaigns' => [
                [
                    'name' => 'Feachtas an Gheimhridh',
                    'advertiser' => 'Foras na Gaeilge',
                    'platform' => 'App & Website',
                    'status' => 'Active',
                    'impressions' => 12408,
                    'clicks' => 286,
                    'colour' => 'green',
                ],
                [
                    'name' => 'Feachtas 2027',
                    'advertiser' => 'Gael Linn',
                    'platform' => 'Mobile app',
                    'status' => 'Draft',
                    'impressions' => 0,
                    'clicks' => 0,
                    'colour' => 'zinc',
                ],
                [
                    'name' => 'Imeachtaí Gaeilge',
                    'advertiser' => 'Oireachtas na Gaeilge',
                    'platform' => 'Website',
                    'status' => 'Active',
                    'impressions' => 12398,
                    'clicks' => 194,
                    'colour' => 'green',
                ],
            ],
        ];
    }
};
?>

<div class="flex w-full flex-col gap-6"
    x-data="{ search: '', status: 'all' }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">
                {{ __('Advertising') }}
            </flux:heading>
            <flux:subheading>
                {{ __('Manage digital advertising campaigns.') }}
            </flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:badge color="zinc">
                {{ __('Demo data') }}
            </flux:badge>

            <flux:button
                :href="route('advertising.create')"
                variant="primary"
                icon="plus"
                wire:navigate>
                {{ __('New campaign') }}
            </flux:button>
        </div>
    </div>

    <flux:separator />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Active campaigns', '2', 'megaphone'],
            ['Creatives', '6', 'photo'],
            ['Impressions', '24,806', 'eye'],
            ['Clicks', '480', 'cursor-arrow-rays'],
        ] as [$label, $value, $icon])
            <flux:card>
                <div class="flex items-center justify-between">
                    <flux:text>{{ __($label) }}</flux:text>

                    @if($icon === 'megaphone')
                        <flux:icon.megaphone class="size-5 text-zinc-400" />
                    @elseif($icon === 'photo')
                        <flux:icon.photo class="size-5 text-zinc-400" />
                    @elseif($icon === 'eye')
                        <flux:icon.eye class="size-5 text-zinc-400" />
                    @else
                        <flux:icon.cursor-arrow-rays class="size-5 text-zinc-400" />
                    @endif
                </div>

                <div class="mt-3 text-3xl font-semibold tabular-nums">
                    {{ $value }}
                </div>
            </flux:card>
        @endforeach
    </div>

    <div class="grid gap-4 md:grid-cols-2">

        <a href="{{ route('advertising.creatives') }}"
            wire:navigate
            class="block rounded-xl border border-zinc-200 p-5
                hover:bg-zinc-50 dark:border-zinc-700
                dark:bg-zinc-900 dark:hover:bg-zinc-800">

            <div class="flex items-center gap-4">
                <div class="rounded-xl bg-violet-500/10 p-3">
                    <flux:icon.photo class="size-6 text-violet-500" />
                </div>

                <div class="flex-1">
                    <flux:heading>{{ __('Creative library') }}</flux:heading>
                    <flux:text>{{ __('Manage advertising assets.') }}</flux:text>
                </div>

                <flux:icon.chevron-right class="size-5 text-zinc-400" />
            </div>
        </a>

        <a href="{{ route('advertising.placements') }}"
            wire:navigate
            class="block rounded-xl border border-zinc-200 p-5
                hover:bg-zinc-50 dark:border-zinc-700
                dark:bg-zinc-900 dark:hover:bg-zinc-800">

            <div class="flex items-center gap-4">
                <div class="rounded-xl bg-blue-500/10 p-3">
                    <flux:icon.rectangle-group class="size-6 text-blue-500" />
                </div>

                <div class="flex-1">
                    <flux:heading>{{ __('Placements') }}</flux:heading>
                    <flux:text>{{ __('Manage app and website advertising inventory.') }}</flux:text>
                </div>

                <flux:icon.chevron-right class="size-5 text-zinc-400" />
            </div>
        </a>

    </div>

    <flux:card class="space-y-5">

        <flux:heading size="lg">{{ __('Campaigns') }}</flux:heading>

        <div class="flex flex-wrap items-center gap-3">
            <div class="min-w-48 flex-1">
                <flux:input
                    icon="magnifying-glass"
                    x-model="search"
                    :placeholder="__('Search campaigns...')" />
            </div>

            <div class="w-44">
                <flux:select x-model="status">
                    <flux:select.option value="all">{{ __('All statuses') }}</flux:select.option>
                    <flux:select.option value="Active">{{ __('Active') }}</flux:select.option>
                    <flux:select.option value="Draft">{{ __('Draft') }}</flux:select.option>
                </flux:select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="border-b border-zinc-200 text-xs
                    text-zinc-500 dark:border-zinc-700">
                    <tr>
                        @foreach([
                            'Campaign', 'Platform', 'Status',
                            'Impressions', 'Clicks', 'CTR'
                        ] as $heading)
                            <th class="px-3 py-3 font-medium">
                                {{ __($heading) }}
                            </th>
                        @endforeach
                        <th></th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach($campaigns as $campaign)
                        <tr
                            data-search="{{ strtolower($campaign['name'].' '.$campaign['advertiser']) }}"
                            data-status="{{ $campaign['status'] }}"
                            x-show="$el.dataset.search.includes(search.toLowerCase())
                                && (status === 'all' || status === $el.dataset.status)"
                            class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">

                            <td class="px-3 py-4">
                                <div class="font-semibold">{{ $campaign['name'] }}</div>
                                <div class="mt-1 text-xs text-zinc-500">
                                    {{ $campaign['advertiser'] }}
                                </div>
                            </td>

                            <td class="px-3 py-4">
                                {{ __($campaign['platform']) }}
                            </td>

                            <td class="px-3 py-4">
                                <flux:badge :color="$campaign['colour']">
                                    {{ __($campaign['status']) }}
                                </flux:badge>
                            </td>

                            <td class="px-3 py-4 tabular-nums">
                                {{ number_format($campaign['impressions']) }}
                            </td>

                            <td class="px-3 py-4 tabular-nums">
                                {{ number_format($campaign['clicks']) }}
                            </td>

                            <td class="px-3 py-4 tabular-nums">
                                {{ $campaign['impressions']
                                    ? number_format($campaign['clicks'] / $campaign['impressions'] * 100, 2)
                                    : '0.00' }}%
                            </td>

                            <td class="px-3 py-4">
                                <flux:button size="sm"
                                    icon="pencil-square"
                                    :href="route('advertising.create', ['demo' => $loop->index])"
                                    wire:navigate />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </flux:card>
</div>
