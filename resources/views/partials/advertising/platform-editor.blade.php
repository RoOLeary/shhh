@php
    $mobile = $platform === 'mobile';

    $placements = $mobile
        ? [
            'home' => ['Home banner', '1080 × 360', 3],
            'programme' => ['Programme detail', '1080 × 360', 3],
            'podcast' => ['Podcast discovery', '1080 × 1080', 1],
            'player' => ['Player banner', '1080 × 270', 4],
            'news' => ['News feed', '1080 × 540', 2],
        ]
        : [
            'home' => ['Homepage leaderboard', '1440 × 360', 4],
            'programme' => ['Programme detail', '970 × 250', 3.88],
            'article' => ['Article banner', '728 × 90', 8.09],
            'sidebar' => ['Sidebar rectangle', '300 × 250', 1.2],
            'footer' => ['Footer banner', '970 × 90', 10.78],
        ];

    $placementData = collect($placements)->map(fn ($item) => [
        'label' => __($item[0]),
        'dimensions' => $item[1],
        'ratio' => $item[2],
    ])->all();
@endphp

<div class="grid items-start gap-6 xl:grid-cols-2"
    x-data="{
        placement: 'home',
        placements: @js($placementData),
        preview: '',
        filename: '',
        enabled: true,
        headline: '',
        locale: 'ga',
        loadImage(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = URL.createObjectURL(file);
            this.filename = file.name;
        },
        removeImage() {
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = '';
            this.filename = '';
            this.$refs.creativeFile.value = '';
        },
        destroy() {
            if (this.preview) URL.revokeObjectURL(this.preview);
        }
    }">

    <div class="space-y-5">

        <flux:card class="space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <flux:heading size="lg">
                        {{ __($mobile ? 'Mobile app' : 'Website') }}
                    </flux:heading>
                    <flux:text>{{ __('Placement configuration') }}</flux:text>
                </div>

                @if($mobile)
                    <flux:icon.device-phone-mobile class="size-7 text-zinc-400" />
                @else
                    <flux:icon.computer-desktop class="size-7 text-zinc-400" />
                @endif
            </div>

            <flux:select x-model="placement" :label="__('Placement')">
                @foreach($placements as $key => $item)
                    <flux:select.option :value="$key">
                        {{ __($item[0]) }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex items-center justify-between rounded-lg
                bg-zinc-100 p-3 text-xs dark:bg-zinc-800">
                <span>{{ __('Recommended dimensions') }}</span>
                <span class="font-mono" x-text="placements[placement].dimensions + ' px'"></span>
            </div>

            <flux:switch x-model="enabled" :label="__('Enabled')" />
        </flux:card>

        <flux:card class="space-y-5">
            <flux:heading size="lg">{{ __('Creative') }}</flux:heading>

            <div class="flex gap-2">
                <button type="button"
                    x-on:click="locale = 'ga'"
                    x-bind:class="locale === 'ga' ? 'ring-2 ring-blue-500' : ''"
                    class="rounded-md border border-zinc-300 px-3 py-2
                        text-sm dark:border-zinc-700">
                    Gaeilge
                </button>

                <button type="button"
                    x-on:click="locale = 'en'"
                    x-bind:class="locale === 'en' ? 'ring-2 ring-blue-500' : ''"
                    class="rounded-md border border-zinc-300 px-3 py-2
                        text-sm dark:border-zinc-700">
                    English
                </button>
            </div>

            <input type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                x-ref="creativeFile"
                x-on:change="loadImage($event)"
                class="hidden" />

            <button type="button"
                x-on:click="$refs.creativeFile.click()"
                class="flex min-h-40 w-full flex-col items-center
                    justify-center gap-3 overflow-hidden rounded-xl
                    border-2 border-dashed border-zinc-300 p-4
                    dark:border-zinc-700">

                <template x-if="preview">
                    <img :src="preview"
                        class="max-h-48 w-full rounded-lg object-contain"
                        alt="" />
                </template>

                <template x-if="!preview">
                    <div class="flex flex-col items-center gap-2">
                        <flux:icon.arrow-up-tray class="size-8 text-zinc-400" />
                        <span class="text-sm font-medium">
                            {{ __('Upload creative') }}
                        </span>
                        <span class="text-xs text-zinc-500">
                            PNG, JPG, WebP, GIF
                        </span>
                    </div>
                </template>
            </button>

            <div x-show="preview" x-cloak
                class="flex items-center justify-between gap-3">
                <span class="truncate text-xs text-zinc-500" x-text="filename"></span>
                <flux:button size="sm" icon="trash"
                    x-on:click="removeImage()" />
            </div>

            <flux:button icon="photo" disabled class="w-full">
                {{ __('Choose from creative library') }}
            </flux:button>

            <flux:separator />

            <div x-show="locale === 'ga'" class="space-y-4">
                <flux:input :label="__('Headline').' (GA)'" x-model="headline" />
                <flux:textarea :label="__('Alternative text').' (GA)'" rows="2" />
                <flux:input :label="__('Call to action').' (GA)'" />
            </div>

            <div x-show="locale === 'en'" x-cloak class="space-y-4">
                <flux:input :label="__('Headline').' (EN)'" />
                <flux:textarea :label="__('Alternative text').' (EN)'" rows="2" />
                <flux:input :label="__('Call to action').' (EN)'" />
            </div>

            <flux:input type="url"
                :label="__('Destination URL')"
                placeholder="https://..." />

            <flux:select :label="__('Creative format')">
                <flux:select.option>{{ __('Static image') }}</flux:select.option>
                <flux:select.option>GIF</flux:select.option>
                <flux:select.option disabled>HTML5</flux:select.option>
                <flux:select.option disabled>{{ __('Video') }}</flux:select.option>
            </flux:select>
        </flux:card>

    </div>

    {{-- Contextual preview --}}
    <flux:card class="space-y-5">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">{{ __('Preview') }}</flux:heading>
            <flux:badge>{{ __('Prototype') }}</flux:badge>
        </div>

        <div class="rounded-xl bg-zinc-100 p-4 dark:bg-zinc-950">

            @if($mobile)
                <div class="mx-auto max-w-[280px] overflow-hidden rounded-[32px]
                    border-[5px] border-zinc-700 bg-zinc-900 text-white shadow-xl">

                    <div class="flex justify-between px-5 pt-4 text-[10px]">
                        <span>9:41</span>
                        <span>●●● ▰</span>
                    </div>

                    <div class="flex items-center justify-between p-4">
                        <div class="font-bold">Raidió na Life</div>
                        <flux:icon.bars-3 class="size-5" />
                    </div>

                    <div class="space-y-4 px-3 pb-5">

                        <div class="rounded-xl bg-zinc-800 p-4">
                            <div class="text-[10px] font-bold text-red-400">
                                AR AN AER
                            </div>
                            <div class="mt-2 text-sm font-semibold">Rithim na Cathrach</div>
                            <div class="mt-1 text-xs text-zinc-400">106.4 FM</div>
                            <div class="mt-4 flex justify-center">
                                <flux:icon.play-circle class="size-10" />
                            </div>
                        </div>

                        @include('partials.advertising.preview-creative')

                        <div class="text-sm font-semibold">Podchraoltaí</div>

                        @foreach(['Ceol na Life', 'Beo Beoga', 'Eadra'] as $title)
                            <div class="flex items-center gap-3">
                                <div class="size-12 rounded-lg bg-zinc-700"></div>
                                <div>
                                    <div class="text-xs font-medium">{{ $title }}</div>
                                    <div class="mt-2 h-1.5 w-20 rounded bg-zinc-700"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex justify-around border-t border-zinc-700 p-4">
                        <flux:icon.home class="size-5" />
                        <flux:icon.calendar-days class="size-5" />
                        <flux:icon.signal class="size-5 text-red-400" />
                        <flux:icon.musical-note class="size-5" />
                    </div>
                </div>
            @else
                <div class="overflow-hidden rounded-lg border border-zinc-700
                    bg-zinc-900 text-white">

                    <div class="flex items-center gap-1.5 bg-zinc-800 p-3">
                        @foreach(['red', 'amber', 'green'] as $colour)
                            <span class="size-2 rounded-full bg-zinc-500"></span>
                        @endforeach
                        <div class="ml-2 flex-1 rounded bg-zinc-700 px-3 py-1
                            text-center text-[10px] text-zinc-300">
                            raidionalife.ie
                        </div>
                    </div>

                    <div class="space-y-4 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="font-bold">Raidió na Life</span>
                            <span class="text-[10px] text-zinc-400">
                                Cláir · Nuacht · Podchraoltaí
                            </span>
                        </div>

                        <div class="rounded-lg bg-zinc-800 p-5">
                            <div class="text-[10px] font-bold text-red-400">
                                AR AN AER
                            </div>
                            <div class="mt-2 text-lg font-bold">
                                Rithim na Cathrach
                            </div>
                            <div class="mt-3 text-xs text-zinc-400">
                                Éist linn beo · 106.4 FM
                            </div>
                        </div>

                        @include('partials.advertising.preview-creative')

                        <div class="grid grid-cols-3 gap-3">
                            @foreach(range(1, 3) as $item)
                                <div class="space-y-2">
                                    <div class="aspect-video rounded bg-zinc-700"></div>
                                    <div class="h-2 rounded bg-zinc-700"></div>
                                    <div class="h-2 w-2/3 rounded bg-zinc-800"></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

        </div>

        <div class="flex items-center justify-between text-xs text-zinc-500">
            <span x-text="placements[placement].label"></span>
            <span x-text="placements[placement].dimensions + ' px'"></span>
        </div>

        <flux:text size="sm">
            {{ __('Illustrative placement preview.') }}
        </flux:text>
    </flux:card>

</div>
