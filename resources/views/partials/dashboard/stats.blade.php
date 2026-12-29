<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

    @foreach([
        [
            'Live playback starts',
            $analytics['web']['live'] + $analytics['app']['live'],
            'radio',
        ],
        [
            'Website visitors',
            $analytics['web']['visitors'],
            'globe-alt',
        ],
        [
            'Podcast plays',
            $analytics['app']['podcasts'],
            'microphone',
        ],
        [
            'App users',
            $analytics['app']['visitors'],
            'device-phone-mobile',
        ],
    ] as [$label, $value, $icon])

        <flux:card class="space-y-3">

            <div class="flex items-center justify-between gap-2">
                <flux:text>{{ __($label) }}</flux:text>
                <flux:icon :icon="$icon" class="size-5 text-zinc-400" />
            </div>

            <div class="text-3xl font-semibold tracking-tight tabular-nums">
                {{ number_format($value) }}
            </div>

            <flux:text size="sm">
                {{ $days === 1
                    ? __('Today')
                    : __('Last :days days', ['days' => $days]) }}
            </flux:text>

        </flux:card>

    @endforeach

</div>
