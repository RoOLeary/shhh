<?php

use Livewire\Component;

new class extends Component
{
    public function with(): array
    {
        $demo = request()->query('demo');

        $campaigns = [
            ['Feachtas an Gheimhridh', 'Foras na Gaeilge'],
            ['Feachtas 2027', 'Gael Linn'],
            ['Imeachtaí Gaeilge', 'Oireachtas na Gaeilge'],
        ];

        return [
            'campaign' => $campaigns[$demo ?? -1] ?? ['', ''],
        ];
    }
};
?>

<div class="flex w-full flex-col gap-6"
    x-data="{ activeTab: 'general' }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <flux:button
                icon="arrow-left"
                :href="route('advertising')"
                wire:navigate />

            <div>
                <flux:heading size="xl">
                    {{ $campaign[0] ?: __('New campaign') }}
                </flux:heading>
                <flux:subheading>{{ __('Advertising') }}</flux:subheading>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <flux:badge>{{ __('Prototype') }}</flux:badge>
            <flux:button disabled>{{ __('Save draft') }}</flux:button>
            <flux:button variant="primary" disabled>
                {{ __('Publish') }}
            </flux:button>
        </div>
    </div>

    <div class="flex gap-5 overflow-x-auto border-b
        border-zinc-200 dark:border-zinc-700">

        @foreach([
            'general' => 'General',
            'mobile' => 'Mobile app',
            'web' => 'Website',
            'schedule' => 'Schedule',
            'analytics' => 'Analytics',
            'settings' => 'Settings',
        ] as $key => $label)
            <button type="button"
                x-on:click="activeTab = '{{ $key }}'"
                x-bind:class="activeTab === '{{ $key }}'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500'"
                class="shrink-0 border-b-2 px-2 py-3 text-sm font-medium">
                {{ __($label) }}
            </button>
        @endforeach
    </div>

    {{-- General --}}
    <div x-show="activeTab === 'general'" class="grid gap-6 xl:grid-cols-3">
        <flux:card class="space-y-5 xl:col-span-2">
            <flux:heading size="lg">{{ __('Campaign details') }}</flux:heading>

            <flux:input :label="__('Campaign name')" :value="$campaign[0]" />
            <flux:input :label="__('Advertiser')" :value="$campaign[1]" />

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input :label="__('Contact name')" />
                <flux:input type="email" :label="__('Contact email')" />
            </div>

            <flux:input type="url" :label="__('Advertiser website')" />

            <flux:textarea :label="__('Internal notes')" rows="5" />
        </flux:card>

        <flux:card class="h-fit space-y-4">
            <flux:heading>{{ __('Distribution') }}</flux:heading>

            <flux:switch :label="__('Mobile app')" checked />
            <flux:switch :label="__('Website')" checked />

            <flux:separator />

            <flux:heading>{{ __('Campaign objective') }}</flux:heading>

            <flux:select>
                <flux:select.option>{{ __('Brand awareness') }}</flux:select.option>
                <flux:select.option>{{ __('Website traffic') }}</flux:select.option>
                <flux:select.option>{{ __('Event promotion') }}</flux:select.option>
                <flux:select.option>{{ __('Sponsorship') }}</flux:select.option>
            </flux:select>
        </flux:card>
    </div>

    {{-- Platform-specific panels --}}
    @foreach(['mobile', 'web'] as $platform)
        <div x-show="activeTab === '{{ $platform }}'" x-cloak>
            @include('partials.advertising.platform-editor', [
                'platform' => $platform,
            ])
        </div>
    @endforeach

    {{-- Schedule --}}
    <div x-show="activeTab === 'schedule'" x-cloak
        class="grid gap-6 xl:grid-cols-2">

        <flux:card class="space-y-5">
            <flux:heading size="lg">{{ __('Campaign schedule') }}</flux:heading>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input type="date" :label="__('Start date')" />
                <flux:input type="date" :label="__('End date')" />
                <flux:input type="time" :label="__('Start time')" />
                <flux:input type="time" :label="__('End time')" />
            </div>

            <flux:text>Europe/Dublin</flux:text>
            <flux:switch :label="__('Run indefinitely')" />
        </flux:card>

        <flux:card class="space-y-5">
            <flux:heading size="lg">{{ __('Delivery rules') }}</flux:heading>

            <flux:select :label="__('Priority')">
                <flux:select.option>{{ __('Normal') }}</flux:select.option>
                <flux:select.option>{{ __('High') }}</flux:select.option>
                <flux:select.option>{{ __('Low') }}</flux:select.option>
            </flux:select>

            <flux:input type="number" min="1"
                :label="__('Impression limit')" />

            <flux:input type="number" min="1"
                :label="__('Daily impression limit')" />

            <flux:input type="number" min="1"
                :label="__('Frequency cap per visitor')" />
        </flux:card>
    </div>

    {{-- Analytics --}}
    <div x-show="activeTab === 'analytics'" x-cloak class="space-y-5">

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                'Impressions' => '12,408',
                'Unique impressions' => '2,416',
                'Clicks' => '286',
                'CTR' => '2.30%',
            ] as $label => $value)
                <flux:card>
                    <flux:text>{{ __($label) }}</flux:text>
                    <div class="mt-3 text-3xl font-semibold">{{ $value }}</div>
                </flux:card>
            @endforeach
        </div>

        <flux:card class="space-y-5">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">{{ __('Campaign performance') }}</flux:heading>
                <flux:badge>{{ __('Demo data') }}</flux:badge>
            </div>

            <div class="flex h-48 items-end gap-2">
                @foreach([22,35,29,48,42,63,52,75,60,82,72,95,84,100] as $height)
                    <div class="flex-1 rounded-t bg-emerald-500/60"
                        style="height: {{ $height }}%"></div>
                @endforeach
            </div>

            <div class="flex justify-between text-xs text-zinc-500">
                <span>01/12</span>
                <span>07/12</span>
                <span>14/12</span>
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading>{{ __('Performance by platform') }}</flux:heading>

            @foreach([
                ['Mobile app', '8,240', 66],
                ['Website', '4,168', 34],
            ] as [$label, $value, $percentage])
                <div class="space-y-2">
                    <div class="flex justify-between text-sm">
                        <span>{{ __($label) }}</span>
                        <span>{{ $value }}</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                        <div class="h-full rounded-full bg-blue-500"
                            style="width: {{ $percentage }}%"></div>
                    </div>
                </div>
            @endforeach
        </flux:card>
    </div>

    {{-- Settings --}}
    <div x-show="activeTab === 'settings'" x-cloak>
        <flux:card class="max-w-3xl space-y-5">
            <flux:heading size="lg">{{ __('Campaign settings') }}</flux:heading>

            <flux:select :label="__('Status')">
                @foreach(['Draft', 'Active', 'Paused', 'Archived'] as $status)
                    <flux:select.option>{{ __($status) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:switch :label="__('Track impressions')" checked />
            <flux:switch :label="__('Track clicks')" checked />
            <flux:switch :label="__('Open links externally')" checked />
            <flux:switch :label="__('Display advertising label')" checked />

            <flux:separator />

            <flux:button variant="danger" icon="trash" disabled>
                {{ __('Delete campaign') }}
            </flux:button>
        </flux:card>
    </div>

</div>
