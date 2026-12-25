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

        $now = $calendar->now();
        $current = $broadcasts['now'];
        $upcoming = $broadcasts['upcoming'];

        $progress = 0;
        $remaining = 0;
        $start = null;
        $end = null;

        if ($current) {
            $start = CarbonImmutable::parse($current['starts_at'])
                ->setTimezone(BroadcastCalendar::TIMEZONE);

            $end = CarbonImmutable::parse($current['ends_at'])
                ->setTimezone(BroadcastCalendar::TIMEZONE);

            $duration = max(1, $end->timestamp - $start->timestamp);
            $elapsed = $now->timestamp - $start->timestamp;

            $progress = min(100, max(0, $elapsed / $duration * 100));

            $remaining = max(
                0,
                (int) ceil(($end->timestamp - $now->timestamp) / 60)
            );
        }

        return compact(
            'now',
            'current',
            'upcoming',
            'progress',
            'remaining',
            'start',
            'end'
        );
    }
};
?>

<div wire:poll.30s.visible class="grid items-stretch gap-4 xl:grid-cols-3">
    <div class="xl:col-span-2">
        @include('partials.dashboard.on-air')
    </div>

    <div>
        @include('partials.dashboard.up-next')
    </div>
</div>
