<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex w-full flex-col gap-6"
    x-data="{ activeTab: 'general', locale: 'ga' }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:button variant="ghost" icon="arrow-left"
                :href="route('presenters')" wire:navigate>
                {{ __('Presenters') }}
            </flux:button>

            <flux:heading size="xl" class="mt-3">
                {{ __('New presenter') }}
            </flux:heading>
        </div>

        <div class="flex gap-2">
            <flux:button disabled>
                {{ __('Save as draft') }}
            </flux:button>

            <flux:button variant="primary" disabled>
                {{ __('Publish') }}
            </flux:button>
        </div>
    </div>

    <div class="flex flex-wrap gap-5 border-b border-zinc-200
        dark:border-zinc-700">

        @foreach([
            'general' => 'General',
            'assignments' => 'Assignments',
            'social' => 'Social links',
            'settings' => 'Settings',
        ] as $key => $label)

            <button type="button"
                x-on:click="activeTab = '{{ $key }}'"
                x-bind:class="activeTab === '{{ $key }}'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500'"
                class="border-b-2 px-1 pb-3 text-sm font-medium">
                {{ __($label) }}
            </button>

        @endforeach
    </div>

    {{-- General --}}

    <div x-show="activeTab === 'general'" class="space-y-6">

        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Presenter details') }}
            </flux:heading>

            <div class="grid gap-6 md:grid-cols-[180px_1fr]">

                <div class="space-y-3">
                    <div class="flex aspect-square items-center
                        justify-center rounded-xl bg-zinc-100
                        dark:bg-zinc-800">

                        <flux:icon.user-circle
                            class="size-16 text-zinc-400" />
                    </div>

                    <flux:button icon="photo" class="w-full" disabled>
                        {{ __('Upload portrait') }}
                    </flux:button>
                </div>

                <div class="space-y-4">
                    <flux:input :label="__('Full name')" />

                    <flux:input :label="__('Slug')"
                        placeholder="ainm-an-laithreora" />

                    <flux:input :label="__('Email address')"
                        type="email" />

                    <flux:text>
                        {{ __('Email address is for internal use only.') }}
                    </flux:text>
                </div>

            </div>
        </flux:card>

        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Biography') }}
            </flux:heading>

            <div class="flex gap-2">
                @foreach(['ga' => 'Gaeilge', 'en' => 'English'] as $key => $label)
                    <button type="button"
                        x-on:click="locale = '{{ $key }}'"
                        x-bind:class="locale === '{{ $key }}'
                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-black'
                            : 'text-zinc-500'"
                        class="rounded-lg px-4 py-2 text-sm">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @foreach(['ga', 'en'] as $language)
                <div x-show="locale === '{{ $language }}'"
                    x-cloak class="space-y-4">

                    <flux:input :label="__('Role / subtitle')" />

                    <flux:textarea
                        :label="__('Short biography')"
                        rows="3" />

                    <flux:textarea
                        :label="__('Full biography')"
                        rows="8" />

                </div>
            @endforeach

        </flux:card>
    </div>

    {{-- Assignments --}}

    <div x-show="activeTab === 'assignments'"
        x-cloak class="space-y-6">

        <flux:card class="space-y-4">
            <flux:heading size="lg">
                {{ __('Associated programmes') }}
            </flux:heading>

            <flux:input icon="magnifying-glass"
                :placeholder="__('Search programmes')" />

            <flux:text>
                {{ __('No programmes assigned') }}
            </flux:text>

            <flux:button icon="plus" disabled>
                {{ __('Assign programme') }}
            </flux:button>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading size="lg">
                {{ __('Associated podcasts') }}
            </flux:heading>

            <flux:input icon="magnifying-glass"
                :placeholder="__('Search podcasts')" />

            <flux:text>
                {{ __('No podcasts assigned') }}
            </flux:text>

            <flux:button icon="plus" disabled>
                {{ __('Assign podcast') }}
            </flux:button>
        </flux:card>

    </div>

    {{-- Social links --}}

    <div x-show="activeTab === 'social'" x-cloak>
        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Social links') }}
            </flux:heading>

            @foreach([
                'Website',
                'Instagram',
                'Cogar',
                'LinkedIn',
                'TikTok',
            ] as $platform)

                <flux:input type="url"
                    :label="__($platform)"
                    placeholder="https://" />

            @endforeach

        </flux:card>
    </div>

    {{-- Settings --}}

    <div x-show="activeTab === 'settings'" x-cloak>
        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Publication settings') }}
            </flux:heading>

            <flux:select :label="__('Status')">
                <flux:select.option value="draft">
                    {{ __('Draft') }}
                </flux:select.option>

                <flux:select.option value="published">
                    {{ __('Published') }}
                </flux:select.option>

                <flux:select.option value="archived">
                    {{ __('Archived') }}
                </flux:select.option>
            </flux:select>

            <flux:switch :label="__('Featured presenter')" />

            <flux:switch :label="__('Allow listener messages')" />

        </flux:card>
    </div>

</div>
