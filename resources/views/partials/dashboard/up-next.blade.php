<flux:card class="flex h-full flex-col gap-4">

    <div class="flex items-center justify-between">
        <flux:heading size="lg">
            {{ __('Up next') }}
        </flux:heading>

        <flux:icon.calendar-days class="size-5 text-zinc-400" />
    </div>

    <div class="flex-1 space-y-3">
        @forelse($upcoming as $broadcast)

            @php
                $broadcastStart = \Carbon\CarbonImmutable::parse(
                    $broadcast['starts_at']
                )->setTimezone('Europe/Dublin');

                $broadcastEnd = \Carbon\CarbonImmutable::parse(
                    $broadcast['ends_at']
                )->setTimezone('Europe/Dublin');

                $type = $broadcast['broadcast_type'];
            @endphp

            <a
                href="{{ route('shows.edit', $broadcast['programme_id']) }}"
                wire:navigate
                wire:key="upcoming-{{ $broadcast['occurrence_key'] }}"
                class="flex items-center gap-3 border-b border-zinc-200
                    pb-3 last:border-0 dark:border-zinc-800">

                <div class="w-14 shrink-0">
                    <div class="text-sm font-semibold tabular-nums">
                        {{ $broadcastStart->format('H:i') }}
                    </div>

                    <div class="text-xs text-zinc-500">
                        {{ $broadcastEnd->format('H:i') }}
                    </div>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-medium hover:text-[#52a319]">
                        {{ $broadcast['programme']->title }}
                    </div>

                    <div class="mt-1 text-xs text-zinc-500">
                        @unless($broadcastStart->isSameDay($now))
                            {{ $broadcastStart->locale(app()->getLocale())->translatedFormat('D j M') }}
                            ·
                        @endunless

                        {{ $type === 'off_air' ? __('Off air') : __(ucfirst($type)) }}
                    </div>
                </div>

                <span @class([
                    'size-2 shrink-0 rounded-full',
                    'bg-emerald-500' => $type === 'live',
                    'bg-violet-500' => $type === 'recorded',
                    'bg-amber-500' => $type === 'repeat',
                    'bg-zinc-500' => !in_array($type, ['live', 'recorded', 'repeat']),
                ])></span>

            </a>

        @empty
            <div class="flex flex-col items-center gap-3 py-8 text-center">
                <flux:icon.calendar-days class="size-8 text-zinc-400" />
                <flux:text>{{ __('No upcoming broadcast') }}</flux:text>
            </div>
        @endforelse
    </div>

    <flux:button
        variant="ghost"
        icon-trailing="arrow-right"
        :href="route('schedule')"
        wire:navigate
        class="w-full">
        {{ __('View schedule') }}
    </flux:button>

</flux:card>
