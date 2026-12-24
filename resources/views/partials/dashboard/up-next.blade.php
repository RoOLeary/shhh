<flux:card class="space-y-4">

    <div class="flex items-center justify-between">
        <flux:heading size="lg">
            {{ __('Up next') }}
        </flux:heading>

        <flux:icon.calendar-days class="size-5 text-zinc-400" />
    </div>

    @foreach([
        ['10:00', '12:00', 'Ceol na Maidine', 'Live'],
        ['12:00', '12:30', 'Nuacht na Life', 'Live'],
        ['12:30', '14:00', 'Rithim na Cathrach', 'Recorded'],
        ['14:00', '16:00', 'Ceol agus Comhrá', 'Live'],
    ] as [$start, $end, $programme, $type])

        <div class="flex items-center gap-3 border-b border-zinc-200 pb-3 last:border-0 dark:border-zinc-800">

            <div class="w-12 shrink-0">
                <div class="text-sm font-semibold tabular-nums">
                    {{ $start }}
                </div>

                <div class="text-xs text-zinc-500">
                    {{ $end }}
                </div>
            </div>

            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-medium">
                    {{ $programme }}
                </div>

                <div class="mt-1 text-xs text-zinc-500">
                    {{ __($type) }}
                </div>
            </div>

            <span @class([
                'size-2 shrink-0 rounded-full',
                'bg-emerald-500' => $type === 'Live',
                'bg-violet-500' => $type === 'Recorded',
            ])></span>

        </div>

    @endforeach

    <flux:button
        variant="ghost"
        icon-trailing="arrow-right"
        :href="route('schedule')"
        wire:navigate
        class="w-full">
        {{ __('View schedule') }}
    </flux:button>

</flux:card>
