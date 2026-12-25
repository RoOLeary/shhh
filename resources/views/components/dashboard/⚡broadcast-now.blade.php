<?php

use App\Services\Broadcasting\BroadcastCalendar;
use Carbon\CarbonImmutable;
use Livewire\Component;

new class extends Component
{
    public function with(): array
    {
        $calendar = app(BroadcastCalendar::class);
        $broadcasts = $calendar->nowAndNext();

        $current = $broadcasts['now'] ?? null;
        $next = $broadcasts['next'] ?? null;
        $now = $calendar->now();

        $progress = 0;
        $remaining = 0;

        if ($current) {
            $start = CarbonImmutable::parse($current['starts_at']);
            $end = CarbonImmutable::parse($current['ends_at']);

            $duration = max(1, $end->timestamp - $start->timestamp);
            $elapsed = $now->timestamp - $start->timestamp;

            $progress = min(100, max(0, $elapsed / $duration * 100));
            $remaining = max(0, ceil(($end->timestamp - $now->timestamp) / 60));
        }

        return compact(
            'current', 'next', 'now', 'progress', 'remaining'
        );
    }
};
?>

<flux:card wire:poll.30s>
    <div class="grid gap-6 md:grid-cols-3">

        <div class="space-y-3 md:col-span-2">

            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    @if($current)
                        <span class="size-2 animate-pulse rounded-full
                            bg-red-500 motion-reduce:animate-none"></span>
                    @endif

                    <span class="text-xs font-bold uppercase text-red-500">
                        {{ __('On air now') }}
                    </span>
                </div>

                <flux:text class="tabular-nums">
                    {{ $now->format('H:i') }}
                </flux:text>
            </div>

            @if($current)
                <flux:heading size="xl">
                    {{ data_get($current, 'programme.title') }}
                </flux:heading>

                <flux:text>
                    {{ CarbonImmutable::parse($current['starts_at'])->setTimezone('Europe/Dublin')->format('H:i') }}
                    –
                    {{ CarbonImmutable::parse($current['ends_at'])->setTimezone('Europe/Dublin')->format('H:i') }}
                    ·
                    {{ __(':minutes minutes remaining', ['minutes' => $remaining]) }}
                </flux:text>

                <div class="h-1.5 overflow-hidden rounded-full
                    bg-zinc-200 dark:bg-zinc-700">

                    <div class="h-full rounded-full bg-emerald-500"
                        style="width: {{ $progress }}%">
                    </div>
                </div>
            @else
                <flux:heading>
                    {{ __('No broadcast currently scheduled') }}
                </flux:heading>
            @endif
        </div>

        <div class="space-y-2 border-t border-zinc-200 pt-4
            dark:border-zinc-700 md:border-l md:border-t-0
            md:pl-6 md:pt-0">

            <flux:text class="text-xs font-semibold uppercase">
                {{ __('Up next') }}
            </flux:text>

            @if($next)
                <flux:heading size="lg">
                    {{ data_get($next, 'programme.title') }}
                </flux:heading>

                <flux:text>
                    {{ CarbonImmutable::parse($next['starts_at'])->setTimezone('Europe/Dublin')->locale(app()->getLocale())->translatedFormat('D j M · H:i') }}
                </flux:text>
            @else
                <flux:text>
                    {{ __('No upcoming broadcast') }}
                </flux:text>
            @endif

        </div>

    </div>
</flux:card>
