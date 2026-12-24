<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex w-full flex-col gap-6">
    <div>
        <flux:heading size="xl">{{ __('Settings') }}</flux:heading>
        <flux:subheading>{{ __('Manage platform configuration and integrations.') }}</flux:subheading>
    </div>

    <flux:separator />

    <div x-data="{ activeTab: 'general' }">
        <div role="tablist" class="flex flex-wrap gap-6 border-b border-zinc-200 dark:border-zinc-700">
            <button
                type="button"
                role="tab"
                x-on:click="activeTab = 'general'"
                x-bind:aria-selected="activeTab === 'general'"
                x-bind:class="activeTab === 'general'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white'"
                class="border-b-2 px-1 pb-3 text-sm font-medium transition-colors cursor-pointer"
            >
                {{ __('General') }}
            </button>
            <button
                type="button"
                role="tab"
                x-on:click="activeTab = 'seo'"
                x-bind:aria-selected="activeTab === 'seo'"
                x-bind:class="activeTab === 'seo'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white'"
                class="border-b-2 px-1 pb-3 text-sm font-medium transition-colors cursor-pointer"
            >
                {{ __('SEO & metadata') }}
            </button>
            <button
                type="button"
                role="tab"
                x-on:click="activeTab = 'social'"
                x-bind:aria-selected="activeTab === 'social'"
                x-bind:class="activeTab === 'social'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white'"
                class="border-b-2 px-1 pb-3 text-sm font-medium transition-colors cursor-pointer"
            >
                {{ __('Social sharing') }}
            </button>
            <button
                type="button"
                role="tab"
                x-on:click="activeTab = 'integrations'"
                x-bind:aria-selected="activeTab === 'integrations'"
                x-bind:class="activeTab === 'integrations'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white'"
                class="border-b-2 px-1 pb-3 text-sm font-medium transition-colors cursor-pointer"
            >
                {{ __('Integrations') }}
            </button>
            <button
                type="button"
                role="tab"
                x-on:click="activeTab = 'broadcasting'"
                x-bind:aria-selected="activeTab === 'broadcasting'"
                x-bind:class="activeTab === 'broadcasting'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white'"
                class="border-b-2 px-1 pb-3 text-sm font-medium transition-colors cursor-pointer"
            >
                {{ __('Broadcasting') }}
            </button>
        </div>

        <div role="tabpanel" x-show="activeTab === 'general'" x-cloak>
            <div class="max-w-3xl space-y-6 py-4">
                <flux:heading size="lg">{{ __('General') }}</flux:heading>

                <flux:input :label="__('Site name')" type="text" disabled />
                <flux:input :label="__('Site URL')" type="url" disabled />
                <flux:input :label="__('Contact email')" type="email" disabled />
                <flux:textarea :label="__('Default site description')" rows="3" disabled />

                <flux:separator />

                <div class="flex items-center justify-between gap-4">
                    <flux:text>{{ __('Configuration coming soon.') }}</flux:text>
                    <flux:button variant="primary" disabled>
                        {{ __('Save changes') }}
                    </flux:button>
                </div>
            </div>
        </div>

        <div role="tabpanel" x-show="activeTab === 'seo'" x-cloak>
            <div class="max-w-3xl space-y-6 py-4">
                <flux:heading size="lg">{{ __('SEO & metadata') }}</flux:heading>

                <flux:input :label="__('Default meta title')" type="text" disabled />
                <flux:textarea :label="__('Default meta description')" rows="3" disabled />
                <flux:input :label="__('Title suffix')" type="text" disabled />
                <flux:input :label="__('Canonical base URL')" type="url" disabled />

                <flux:separator />

                <div class="flex items-center justify-between gap-4">
                    <flux:text>{{ __('Configuration coming soon.') }}</flux:text>
                    <flux:button variant="primary" disabled>
                        {{ __('Save changes') }}
                    </flux:button>
                </div>
            </div>
        </div>

        <div role="tabpanel" x-show="activeTab === 'social'" x-cloak>
            <div class="max-w-3xl space-y-6 py-4">
                <flux:heading size="lg">{{ __('Social sharing') }}</flux:heading>

                <flux:input :label="__('Default Open Graph title')" type="text" disabled />
                <flux:textarea :label="__('Default Open Graph description')" rows="3" disabled />
                <flux:input :label="__('Default Open Graph image URL')" type="url" disabled />
                <flux:input :label="__('Facebook URL')" type="url" disabled />
                <flux:input :label="__('Instagram URL')" type="url" disabled />
                <flux:input :label="__('YouTube URL')" type="url" disabled />

                <flux:separator />

                <div class="flex items-center justify-between gap-4">
                    <flux:text>{{ __('Configuration coming soon.') }}</flux:text>
                    <flux:button variant="primary" disabled>
                        {{ __('Save changes') }}
                    </flux:button>
                </div>
            </div>
        </div>

        <div role="tabpanel" x-show="activeTab === 'integrations'" x-cloak>
            <div class="max-w-3xl space-y-6 py-4">
                <flux:heading size="lg">{{ __('Integrations') }}</flux:heading>

                <flux:input :label="__('Content API URL')" type="url" disabled />
                <flux:input :label="__('Schedule API URL')" type="url" disabled />
                <flux:input :label="__('Podcast API URL')" type="url" disabled />
                <flux:input :label="__('Analytics endpoint')" type="url" disabled />

                <flux:separator />

                <div class="flex items-center justify-between gap-4">
                    <flux:text>{{ __('Configuration coming soon.') }}</flux:text>
                    <flux:button variant="primary" disabled>
                        {{ __('Save changes') }}
                    </flux:button>
                </div>
            </div>
        </div>

        <div role="tabpanel" x-show="activeTab === 'broadcasting'" x-cloak>
            <div class="max-w-3xl space-y-6 py-4">
                <flux:heading size="lg">{{ __('Broadcasting') }}</flux:heading>

                <flux:input :label="__('Live stream URL')" type="url" disabled />
                <flux:input :label="__('Alternative stream URL')" type="url" disabled />
                <flux:input :label="__('Now playing API URL')" type="url" disabled />
                <flux:input :label="__('Station frequency')" type="text" disabled />

                <flux:separator />

                <div class="flex items-center justify-between gap-4">
                    <flux:text>{{ __('Configuration coming soon.') }}</flux:text>
                    <flux:button variant="primary" disabled>
                        {{ __('Save changes') }}
                    </flux:button>
                </div>
            </div>
        </div>
    </div>
</div>
