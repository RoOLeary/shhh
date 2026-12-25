<?php

use Livewire\Component;

new class extends Component {};
?>

<div class="flex w-full flex-col gap-6"
    x-data="{
        platform: 'all',
        files: [],
        addFiles(event) {
            for (const file of event.target.files) {
                this.files.push({
                    name: file.name,
                    size: Math.round(file.size / 1024),
                    url: URL.createObjectURL(file)
                });
            }
            event.target.value = '';
        },
        removeFile(index) {
            URL.revokeObjectURL(this.files[index].url);
            this.files.splice(index, 1);
        },
        destroy() {
            this.files.forEach(file => URL.revokeObjectURL(file.url));
        }
    }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <flux:button icon="arrow-left"
                :href="route('advertising')" wire:navigate />

            <div>
                <flux:heading size="xl">{{ __('Creative library') }}</flux:heading>
                <flux:subheading>{{ __('Manage advertising assets.') }}</flux:subheading>
            </div>
        </div>

        <input type="file" multiple
            accept="image/png,image/jpeg,image/webp,image/gif"
            x-ref="uploads"
            x-on:change="addFiles($event)"
            class="hidden" />

        <flux:button variant="primary" icon="arrow-up-tray"
            x-on:click="$refs.uploads.click()">
            {{ __('Upload creative') }}
        </flux:button>
    </div>

    <flux:separator />

    <div class="flex items-center justify-between">
        <flux:badge>{{ __('Demo data') }}</flux:badge>

        <div class="w-48">
            <flux:select x-model="platform">
                <flux:select.option value="all">{{ __('All platforms') }}</flux:select.option>
                <flux:select.option value="mobile">{{ __('Mobile app') }}</flux:select.option>
                <flux:select.option value="web">{{ __('Website') }}</flux:select.option>
            </flux:select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">

        @foreach([
            ['Foras na Gaeilge', 'Bí linn.', 'mobile', '1080 × 360', 'bg-lime-100 text-lime-950'],
            ['Gael Linn', 'Gaeilge gach lá.', 'mobile', '1080 × 1080', 'bg-blue-100 text-blue-950'],
            ['Oireachtas', 'Ceol agus cultúr.', 'web', '1440 × 360', 'bg-orange-100 text-orange-950'],
            ['Foras na Gaeilge', 'Ár dteanga.', 'web', '300 × 250', 'bg-emerald-100 text-emerald-950'],
            ['Gael Linn', 'Labhair Gaeilge.', 'web', '728 × 90', 'bg-violet-100 text-violet-950'],
            ['Oireachtas', 'Bí páirteach.', 'mobile', '1080 × 270', 'bg-rose-100 text-rose-950'],
        ] as [$advertiser, $headline, $type, $dimensions, $colour])

            <flux:card class="space-y-3"
                data-platform="{{ $type }}"
                x-show="platform === 'all' || platform === $el.dataset.platform">

                <div class="flex aspect-video flex-col items-center
                    justify-center rounded-lg p-4 text-center {{ $colour }}">
                    <div class="text-xs font-medium uppercase tracking-widest">
                        {{ $advertiser }}
                    </div>
                    <div class="mt-2 text-2xl font-bold">{{ $headline }}</div>
                </div>

                <flux:heading>{{ $advertiser }}</flux:heading>

                <div class="flex items-center justify-between">
                    <flux:text size="sm">{{ $dimensions }} px</flux:text>
                    <flux:badge>{{ __($type === 'mobile' ? 'Mobile app' : 'Website') }}</flux:badge>
                </div>

                <flux:button size="sm" icon="link" disabled class="w-full">
                    {{ __('Assign to campaign') }}
                </flux:button>
            </flux:card>
        @endforeach

        <template x-for="(file, index) in files" :key="file.url">
            <div class="space-y-3 rounded-xl border border-zinc-200
                p-4 dark:border-zinc-700 dark:bg-zinc-900">

                <img :src="file.url"
                    class="aspect-video w-full rounded-lg bg-zinc-100
                        object-contain dark:bg-zinc-950"
                    alt="" />

                <div class="truncate text-sm font-medium" x-text="file.name"></div>

                <div class="flex items-center justify-between">
                    <span class="text-xs text-zinc-500" x-text="file.size + ' KB'"></span>
                    <span class="text-xs text-amber-500">{{ __('Local preview') }}</span>
                </div>

                <button type="button"
                    x-on:click="removeFile(index)"
                    class="text-sm text-red-500">
                    {{ __('Remove') }}
                </button>
            </div>
        </template>
    </div>
</div>
