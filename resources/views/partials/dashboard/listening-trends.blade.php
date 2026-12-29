@php
    $series = $analytics['series'];

    $webKey = $traffic ? 'web_views' : 'web_live';
    $appKey = $traffic ? 'app_views' : 'app_live';

    $maximum = max(
        1,
        collect($series)->max($webKey),
        collect($series)->max($appKey)
    );

    $maximum = ceil($maximum / 4) * 4;
    $count = count($series);

    $x = fn ($index) => 42 + ($index / max(1, $count - 1)) * 578;
    $y = fn ($value) => 185 - ($value / $maximum) * 165;

    $points = fn ($key) => collect($series)
        ->map(fn ($row, $index) =>
            round($x($index), 2).','.round($y($row[$key]), 2)
        )->implode(' ');

    $labelInterval = max(1, (int) ceil($count / 7));
@endphp

<flux:card class="space-y-5">

    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="lg">
                {{ $traffic
                    ? __('Traffic and engagement')
                    : __('Live playback starts') }}
            </flux:heading>

            <flux:subheading>
                {{ $traffic
                    ? __('Website page views and app screen views')
                    : __('Playback starts by hour') }}
            </flux:subheading>
        </div>

        <flux:badge color="zinc">
            {{ $days === 1 ? __('Today') : __('Last :days days', ['days' => $days]) }}
        </flux:badge>
    </div>

    <svg viewBox="0 0 640 230" class="w-full"
        role="img"
        aria-label="{{ $traffic ? __('Audience traffic') : __('Live playback starts') }}">

        @for($i = 0; $i <= 4; $i++)
            @php
                $value = $maximum * $i / 4;
                $position = $y($value);
            @endphp

            <line x1="42" x2="620"
                y1="{{ $position }}" y2="{{ $position }}"
                class="stroke-zinc-200 dark:stroke-zinc-800" />

            <text x="34" y="{{ $position + 4 }}"
                text-anchor="end"
                class="fill-zinc-500" font-size="10">
                {{ number_format($value) }}
            </text>
        @endfor

        <polyline
            points="{{ $points($webKey) }}"
            fill="none"
            stroke="#52a319"
            stroke-width="2.5"
            stroke-linejoin="round"
            stroke-linecap="round" />

        <polyline
            points="{{ $points($appKey) }}"
            fill="none"
            stroke="#6366f1"
            stroke-width="2.5"
            stroke-linejoin="round"
            stroke-linecap="round" />

        @foreach($series as $index => $row)
            <circle cx="{{ $x($index) }}"
                cy="{{ $y($row[$webKey]) }}"
                r="2" fill="#52a319" />

            <circle cx="{{ $x($index) }}"
                cy="{{ $y($row[$appKey]) }}"
                r="2" fill="#6366f1" />

            @if($index % $labelInterval === 0)
                <text x="{{ $x($index) }}" y="211"
                    text-anchor="middle"
                    class="fill-zinc-500" font-size="10">
                    {{ $row['label'] }}
                </text>
            @endif
        @endforeach

    </svg>

    <div class="flex justify-center gap-6 text-sm">
        <div class="flex items-center gap-2">
            <span class="size-2 rounded-full bg-[#52a319]"></span>
            {{ __('Website') }}
        </div>

        <div class="flex items-center gap-2">
            <span class="size-2 rounded-full bg-indigo-500"></span>
            {{ __('Mobile app') }}
        </div>
    </div>

</flux:card>
