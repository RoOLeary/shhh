<?php

use App\Services\Analytics\PostHogService;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public bool $detailed = false;

    #[Locked]
    public int $days = 1;

    public function mount(bool $detailed = false): void
    {
        $this->detailed = $detailed;
        $this->days = $detailed ? 30 : 1;
    }

    public function setDays(int $days): void
    {
        if ($this->detailed && in_array($days, [7, 30], true)) {
            $this->days = $days;
        }
    }

    public function placeholder(): string
    {
        return '<div class="h-48 animate-pulse rounded-xl bg-zinc-100 dark:bg-zinc-800"></div>';
    }

    public function with(): array
    {
        try {
            $analytics = app(PostHogService::class)
                ->audience($this->days);
        } catch (\Throwable $exception) {
            Log::warning('PostHog analytics unavailable.');
            $analytics = null;
        }

        return compact('analytics');
    }
};
?>

<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">

        <flux:text size="sm">
            {{ __('Includes development and unclassified traffic.') }}
        </flux:text>

        @if($detailed)
            <div class="flex gap-2">
                @foreach([7, 30] as $period)
                    <flux:button
                        size="sm"
                        :variant="$days === $period ? 'primary' : 'ghost'"
                        wire:click="setDays({{ $period }})">
                        {{ __('Last :days days', ['days' => $period]) }}
                    </flux:button>
                @endforeach
            </div>
        @endif

    </div>

    @if($analytics === null)

        <flux:card>
            <flux:heading>{{ __('Analytics unavailable') }}</flux:heading>
            <flux:text>
                {{ __('Unable to retrieve PostHog statistics.') }}
            </flux:text>
        </flux:card>

    @else

        @include('partials.dashboard.stats')

        @if($detailed)

            @include('partials.dashboard.listening-trends', [
                'traffic' => true,
            ])

            <flux:card class="space-y-4">
                <flux:heading size="lg">
                    {{ __('Platform breakdown') }}
                </flux:heading>

                @foreach([
                    ['Website', 'web', 'Page views'],
                    ['Mobile app', 'app', 'Screen views'],
                ] as [$label, $platform, $metric])

                    <div class="flex items-center justify-between border-b
                        border-zinc-200 py-3 dark:border-zinc-800">

                        <div>
                            <flux:heading>{{ __($label) }}</flux:heading>
                            <flux:text>{{ __($metric) }}</flux:text>
                        </div>

                        <span class="text-xl font-semibold tabular-nums">
                            {{ number_format($analytics[$platform]['views']) }}
                        </span>
                    </div>

                @endforeach
            </flux:card>

        @else

            <div class="grid items-start gap-6 xl:grid-cols-3">
                <div class="xl:col-span-2">
                    @include('partials.dashboard.listening-trends', [
                        'traffic' => false,
                    ])
                </div>

                @include('partials.dashboard.social-mentions')
            </div>

        @endif

    @endif

</div>
