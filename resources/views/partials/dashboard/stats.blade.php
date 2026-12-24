<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

    @foreach([
        ['Listeners today', '1,284', '+12.4%'],
        ['Website visitors', '842', '+8.2%'],
        ['Podcast plays', '326', '+16.8%'],
        ['App users', '412', '+5.2%'],
    ] as [$label, $value, $change])

        <flux:card class="space-y-3">

            <div class="flex items-center justify-between gap-2">
                <flux:text>{{ __($label) }}</flux:text>

                @switch($label)
                    @case('Listeners today')
                        <flux:icon.radio class="size-5 text-zinc-400" />
                        @break
                    @case('Website visitors')
                        <flux:icon.globe-alt class="size-5 text-zinc-400" />
                        @break
                    @case('Podcast plays')
                        <flux:icon.microphone class="size-5 text-zinc-400" />
                        @break
                    @default
                        <flux:icon.device-phone-mobile class="size-5 text-zinc-400" />
                @endswitch
            </div>

            <div class="text-3xl font-semibold tracking-tight tabular-nums">
                {{ $value }}
            </div>

            <div class="flex items-center gap-2 text-xs">
                <span class="font-medium text-emerald-600 dark:text-emerald-400">
                    {{ $change }}
                </span>

                <span class="text-zinc-500">
                    {{ __('vs yesterday') }}
                </span>
            </div>

        </flux:card>

    @endforeach

</div>
