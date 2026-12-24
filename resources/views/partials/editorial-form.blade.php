<div class="@container flex w-full flex-col gap-6"
    x-data="{ contentLocale: 'ga' }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <flux:button variant="ghost" icon="arrow-left"
                :href="route($isPost ? 'news' : 'pages')"
                wire:navigate />

            <flux:heading size="xl">
                {{ __($isPost ? 'New article' : 'New page') }}
            </flux:heading>
        </div>

        <div class="flex items-center gap-2">
            <flux:button :href="route($isPost ? 'news' : 'pages')"
                wire:navigate>
                {{ __('Cancel') }}
            </flux:button>

            <flux:button disabled>
                {{ __('Save as draft') }}
            </flux:button>

            <flux:button variant="primary" disabled>
                {{ __('Publish') }}
            </flux:button>
        </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 @3xl:grid-cols-3">

        {{-- Main editorial column --}}
        <div class="space-y-6 @3xl:col-span-2">

            <flux:card class="space-y-6">
                <div class="flex items-center justify-between">
                    <flux:heading size="lg">
                        {{ __('Content') }}
                    </flux:heading>

                    <div class="flex gap-1">
                        @foreach(['ga' => 'Gaeilge', 'en' => 'English'] as $locale => $label)
                            <button type="button"
                                x-on:click="contentLocale = '{{ $locale }}'"
                                x-bind:class="contentLocale === '{{ $locale }}'
                                    ? 'bg-zinc-900 text-white dark:bg-white dark:text-black'
                                    : 'text-zinc-500'"
                                class="rounded-lg px-3 py-2 text-sm font-medium">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @foreach(['ga', 'en'] as $locale)
                    <div x-show="contentLocale === '{{ $locale }}'"
                        x-cloak class="space-y-6">

                        <flux:input :label="__('Title')" />

                        <flux:input :label="__('Subtitle')" />

                        <flux:field>
                            <flux:label>{{ __('URL slug') }}</flux:label>
                            <flux:input.group>
                                <flux:input.group.prefix>
                                    {{ $isPost ? '/news/' : '/' }}
                                </flux:input.group.prefix>
                                <flux:input placeholder="slug" />
                            </flux:input.group>
                        </flux:field>

                        <flux:textarea
                            :label="__('Excerpt')" rows="3" />

                        <flux:textarea
                            :label="__('Body content')" rows="14" />

                    </div>
                @endforeach
            </flux:card>

            {{-- Media --}}
            <flux:card class="space-y-4">
                <div class="flex items-center justify-between">
                    <flux:heading size="lg">
                        {{ __('Media') }}
                    </flux:heading>

                    <flux:button icon="plus" size="sm" disabled>
                        {{ __('Add media') }}
                    </flux:button>
                </div>

                <div class="flex min-h-32 flex-col items-center
                    justify-center gap-2 rounded-xl border border-dashed
                    border-zinc-300 dark:border-zinc-700">

                    <flux:icon.photo class="size-8 text-zinc-400" />
                    <flux:text>{{ __('No media selected') }}</flux:text>
                </div>
            </flux:card>

            {{-- Search engine metadata --}}
            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('SEO & metadata') }}
                </flux:heading>

                <flux:text>
                    {{ __('Leave blank to inherit site defaults.') }}
                </flux:text>

                @foreach(['ga', 'en'] as $locale)
                    <div x-show="contentLocale === '{{ $locale }}'"
                        x-cloak class="space-y-5">

                        <flux:input :label="__('Meta title')" />

                        <flux:textarea
                            :label="__('Meta description')" rows="3" />

                        <flux:input type="url"
                            :label="__('Canonical URL')" />
                    </div>
                @endforeach

                <flux:checkbox :label="__('Hide from search engines')" />
            </flux:card>

            {{-- Social sharing --}}
            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Social sharing') }}
                </flux:heading>

                @foreach(['ga', 'en'] as $locale)
                    <div x-show="contentLocale === '{{ $locale }}'"
                        x-cloak class="space-y-5">

                        <flux:input :label="__('Open Graph title')" />

                        <flux:textarea
                            :label="__('Open Graph description')" rows="3" />
                    </div>
                @endforeach

                <flux:input type="url"
                    :label="__('Open Graph image URL')" />
            </flux:card>
        </div>

        {{-- Configuration column --}}
        <div class="space-y-6">

            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Publication') }}
                </flux:heading>

                <flux:select :label="__('Status')">
                    <flux:select.option value="draft">
                        {{ __('Draft') }}
                    </flux:select.option>
                    <flux:select.option value="published">
                        {{ __('Published') }}
                    </flux:select.option>
                    <flux:select.option value="scheduled">
                        {{ __('Scheduled') }}
                    </flux:select.option>
                </flux:select>

                <flux:input type="date"
                    :label="__('Publication date')" />

                <flux:input type="time"
                    :label="__('Publication time')" />

                <flux:input :label="__('Author')"
                    :value="auth()->user()->name" readonly />

                <flux:checkbox
                    :label="__('Featured content')" />
            </flux:card>

            <flux:card class="space-y-4">
                <flux:heading size="lg">
                    {{ __('Featured image') }}
                </flux:heading>

                <div class="flex aspect-video items-center justify-center
                    rounded-lg bg-zinc-100 dark:bg-zinc-800">

                    <flux:icon.photo class="size-10 text-zinc-400" />
                </div>

                <flux:button icon="photo" class="w-full" disabled>
                    {{ __('Select from media library') }}
                </flux:button>

                <flux:input :label="__('Alternative text')" />
                <flux:input :label="__('Image credit')" />
            </flux:card>

            @if($isPost)
                <flux:card class="space-y-4">
                    <flux:heading size="lg">
                        {{ __('Categories') }}
                    </flux:heading>

                    <flux:text>
                        {{ __('No categories available') }}
                    </flux:text>

                    <flux:button size="sm" icon="tag"
                        :href="route('news-categories')" wire:navigate>
                        {{ __('Manage categories') }}
                    </flux:button>
                </flux:card>

                <flux:card class="space-y-4">
                    <flux:heading size="lg">
                        {{ __('Tags') }}
                    </flux:heading>

                    <flux:input :placeholder="__('Add tags')" disabled />

                    <flux:button size="sm" icon="tag"
                        :href="route('news-tags')" wire:navigate>
                        {{ __('Manage tags') }}
                    </flux:button>
                </flux:card>
            @else
                <flux:card class="space-y-5">
                    <flux:heading size="lg">
                        {{ __('Page settings') }}
                    </flux:heading>

                    <flux:select :label="__('Page template')">
                        <flux:select.option value="default">
                            {{ __('Default') }}
                        </flux:select.option>
                        <flux:select.option value="full-width">
                            {{ __('Full width') }}
                        </flux:select.option>
                    </flux:select>

                    <flux:checkbox
                        :label="__('Include in navigation')" />

                    <flux:input type="number" min="0"
                        :label="__('Display order')" />
                </flux:card>
            @endif

        </div>
    </div>
</div>
