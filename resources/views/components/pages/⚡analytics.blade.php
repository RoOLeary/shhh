<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>


<div class="flex w-full flex-col gap-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">
                {{ __('Analytics') }}
            </flux:heading>
            <flux:subheading>
                {{ __('Audience and website performance overview.') }}
            </flux:subheading>
        </div>

        <flux:button icon="calendar-days" disabled>
            {{ __('Last 30 days') }}
        </flux:button>
    </div>

    <flux:separator />

    <flux:badge color="zinc">
        {{ __('Demonstration data') }}
    </flux:badge>

    {{-- KPI cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Unique visitors', '12,486', '+12.8%', 'users'],
            ['Page views', '48,291', '+18.4%', 'eye'],
            ['Listening sessions', '8,642', '+8.2%', 'musical-note'],
            ['Podcast plays', '3,294', '+24.6%', 'microphone'],
        ] as [$label, $value, $change, $icon])

            <flux:card class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <flux:text>{{ __($label) }}</flux:text>
                    <flux:icon :icon="$icon" class="size-5 text-zinc-400" />
                </div>

                <div class="text-3xl font-semibold tracking-tight tabular-nums">
                    {{ $value }}
                </div>

                <div class="flex items-center gap-1 text-sm text-emerald-600 dark:text-emerald-400">
                    <flux:icon.arrow-trending-up class="size-4" />
                    {{ $change }}
                </div>
            </flux:card>
        @endforeach
    </div>

    {{-- Traffic chart --}}
    <flux:card class="space-y-6">
        <flux:heading size="lg">
            {{ __('Traffic and engagement') }}
        </flux:heading>

        <svg viewBox="0 0 800 240"
            class="h-auto w-full"
            role="img"
            aria-label="{{ __('Traffic and engagement') }}">

            @foreach([40, 80, 120, 160, 200] as $y)
                <line x1="0" x2="800"
                    y1="{{ $y }}" y2="{{ $y }}"
                    stroke="currentColor" opacity=".08" />
            @endforeach

            <path
                d="M0 180 L60 155 L120 168 L180 112 L240 135
                L300 90 L360 118 L420 74 L480 96 L540 44
                L600 76 L660 30 L720 55 L800 20
                L800 220 L0 220 Z"
                fill="#6366f1" opacity=".08" />

            <path
                d="M0 180 L60 155 L120 168 L180 112 L240 135
                L300 90 L360 118 L420 74 L480 96 L540 44
                L600 76 L660 30 L720 55 L800 20"
                fill="none" stroke="#6366f1"
                stroke-width="3" stroke-linejoin="round" />

            <path
                d="M0 210 L60 185 L120 195 L180 165 L240 180
                L300 148 L360 165 L420 128 L480 145 L540 100
                L600 125 L660 85 L720 100 L800 65"
                fill="none" stroke="#14b8a6"
                stroke-width="3" stroke-linejoin="round" />
        </svg>

        <div class="flex justify-center gap-6 text-sm">
            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-indigo-500"></span>
                {{ __('Visitors') }}
            </div>

            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-teal-500"></span>
                {{ __('Listening') }}
            </div>
        </div>
    </flux:card>

    {{-- Gauges and traffic sources --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">

        @foreach([
            ['Engagement rate', 72, '#14b8a6'],
            ['Mobile devices', 64, '#6366f1'],
        ] as [$label, $value, $color])

            <flux:card class="space-y-4">
                <flux:heading size="lg">{{ __($label) }}</flux:heading>

                <svg viewBox="0 0 200 125"
                    class="mx-auto w-full max-w-56"
                    role="img"
                    aria-label="{{ __($label) }}: {{ $value }}%">

                    <path d="M25 100 A75 75 0 0 1 175 100"
                        fill="none" stroke="currentColor"
                        opacity=".08" stroke-width="15"
                        stroke-linecap="round" />

                    <path d="M25 100 A75 75 0 0 1 175 100"
                        fill="none" stroke="{{ $color }}"
                        stroke-width="15" stroke-linecap="round"
                        pathLength="100"
                        stroke-dasharray="{{ $value }} 100" />

                    <text x="100" y="90" text-anchor="middle"
                        fill="currentColor"
                        font-size="32" font-weight="600">
                        {{ $value }}%
                    </text>
                </svg>
            </flux:card>
        @endforeach

        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Traffic sources') }}
            </flux:heading>

            @foreach([
                ['Direct', 42],
                ['Organic search', 28],
                ['Social media', 21],
                ['Other', 9],
            ] as [$label, $value])

                <div class="space-y-2">
                    <div class="flex justify-between text-sm">
                        <span>{{ __($label) }}</span>
                        <span class="tabular-nums">{{ $value }}%</span>
                    </div>

                    <div class="h-2 overflow-hidden rounded-full
                        bg-zinc-100 dark:bg-zinc-800">
                        <div class="h-full rounded-full bg-indigo-500"
                            style="width: {{ $value }}%">
                        </div>
                    </div>
                </div>
            @endforeach
        </flux:card>
    </div>

    {{-- Programme performance --}}
    <flux:card class="space-y-5">
        <flux:heading size="lg">
            {{ __('Top programmes') }}
        </flux:heading>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-zinc-200 dark:border-zinc-700">
                    <tr class="text-zinc-500">
                        <th class="py-3 text-start font-medium">
                            {{ __('Programme') }}
                        </th>
                        <th class="py-3 text-end font-medium">
                            {{ __('Sessions') }}
                        </th>
                        <th class="py-3 text-end font-medium">
                            {{ __('Average duration') }}
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach([
                        ['A', '1,842', 24],
                        ['B', '1,294', 32],
                        ['C', '986', 18],
                        ['D', '742', 21],
                    ] as [$name, $sessions, $duration])

                        <tr>
                            <td class="py-4 font-medium">
                                {{ __('Programme') }} {{ $name }}
                            </td>
                            <td class="py-4 text-end tabular-nums">
                                {{ $sessions }}
                            </td>
                            <td class="py-4 text-end">
                                {{ $duration }} {{ __('Minutes') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </flux:card>

</div>
