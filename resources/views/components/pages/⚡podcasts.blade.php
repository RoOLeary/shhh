<?php

use App\Services\PodcastCatalogue;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    #[Computed]
    public function feed(): array
    {
        return app(PodcastCatalogue::class)->latest();
    }

    #[Computed]
    public function episodes(): array
    {
        $query = Str::lower(Str::ascii(trim($this->search)));

        return array_values(array_filter(
            $this->feed['episodes'],
            fn (array $episode) => $query === '' || str_contains(
                Str::lower(Str::ascii($episode['title'].' '.$episode['description'])),
                $query,
            ),
        ));
    }

    public function refreshFeed(): void
    {
        app(PodcastCatalogue::class)->latest(refresh: true);

        unset($this->feed, $this->episodes);
    }

    
};
?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Podcasts') }}</flux:heading>
            <flux:subheading>{{ __('Latest episodes from the station’s SoundCloud feed.') }}</flux:subheading>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button
                icon="arrow-path"
                wire:click="refreshFeed"
                wire:loading.attr="disabled"
                wire:target="refreshFeed"
            >
                {{ __('Refresh feed') }}
            </flux:button>

            <flux:button
                variant="primary"
                icon="arrow-top-right-on-square"
                :href="$this->feed['source']"
                target="_blank"
                rel="noopener noreferrer"
            >
                {{ __('Open SoundCloud') }}
            </flux:button>
        </div>
    </div>

    <flux:card>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    @if ($this->feed['unavailable'])
                        <span class="size-2 rounded-full bg-amber-500"></span>
                        <flux:heading>{{ __('Feed unavailable') }}</flux:heading>
                    @else
                        <span class="size-2 rounded-full bg-green-500"></span>
                        <flux:heading>{{ __('SoundCloud RSS') }}</flux:heading>
                    @endif
                </div>

                <flux:text size="sm">
                    @if ($this->feed['fetchedAt'])
                        {{ __('Last updated') }}:
                        {{ \Illuminate\Support\Carbon::parse($this->feed['fetchedAt'])->setTimezone('Europe/Dublin')->format('j M Y, H:i') }}
                    @else
                        {{ __('No successful refresh yet.') }}
                    @endif
                </flux:text>
            </div>

            <flux:badge color="zinc">{{ __('Read only') }}</flux:badge>
        </div>

        @if ($this->feed['unavailable'] && $this->feed['fetchedAt'])
            <div class="mt-4 rounded-lg border border-amber-500/30 bg-amber-500/10 p-3 text-sm text-amber-900 dark:text-amber-200">
                {{ __('Showing the last successful feed snapshot. Try refreshing again shortly.') }}
            </div>
        @endif
    </flux:card>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="w-full sm:max-w-sm">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                :placeholder="__('Search recent episodes')"
                :aria-label="__('Search recent episodes')"
            />
        </div>

        <flux:text size="sm" role="status">
            {{ __('Showing :count of :total recent episodes', ['count' => count($this->episodes), 'total' => count($this->feed['episodes'])]) }}
        </flux:text>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        @forelse ($this->episodes as $episode)
            <article
                wire:key="podcast-{{ $episode['id'] }}"
                class="flex flex-col gap-4 border-b border-zinc-200 p-4 last:border-b-0 sm:flex-row sm:items-start dark:border-zinc-700"
            >
                <div class="flex min-w-0 flex-1 items-start gap-4">
                    <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                        @if ($episode['image'])
                            <img src="{{ $episode['image'] }}" alt="" loading="lazy" class="size-full object-cover" />
                        @else
                            <flux:icon.musical-note class="size-8 text-zinc-400" />
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                            @if ($episode['publishedAt'])
                                <time datetime="{{ $episode['publishedAt'] }}">
                                    {{ \Illuminate\Support\Carbon::parse($episode['publishedAt'])->setTimezone('Europe/Dublin')->format('j M Y') }}
                                </time>
                            @endif

                            @if ($episode['duration'])
                                <span class="flex items-center gap-1">
                                    <flux:icon.clock class="size-3.5" />
                                    {{ $episode['duration'] }}
                                </span>
                            @endif
                        </div>

                        <flux:heading size="lg" class="break-words">{{ $episode['title'] }}</flux:heading>

                        @if ($episode['description'])
                            <flux:text class="line-clamp-2">{{ $episode['description'] }}</flux:text>
                        @endif

                        @if ($episode['audio'])
                            <details class="max-w-sm text-sm" wire:ignore>
                                <summary class="cursor-pointer font-medium text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">
                                    {{ __('Preview audio') }}
                                </summary>
                                <audio class="mt-3 h-10 w-full" controls preload="none" src="{{ $episode['audio'] }}">
                                    {{ __('Your browser does not support audio playback.') }}
                                </audio>
                            </details>
                        @endif
                    </div>
                </div>

                @if ($episode['href'])
                    <flux:button
                        size="sm"
                        icon="arrow-top-right-on-square"
                        :href="$episode['href']"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="shrink-0 self-start"
                    >
                        {{ __('View on SoundCloud') }}
                    </flux:button>
                @endif
            </article>
        @empty
            <div class="flex min-h-48 flex-col items-center justify-center gap-3 p-6 text-center">
                <flux:icon.musical-note class="size-8 text-zinc-400" />
                <flux:heading size="lg">{{ __('No episodes found') }}</flux:heading>
                <flux:text>
                    {{ $this->search !== '' ? __('Try a different search.') : __('Refresh the feed to try again.') }}
                </flux:text>
                @if ($this->search !== '')
                    <flux:button size="sm" wire:click="$set('search', '')">{{ __('Clear search') }}</flux:button>
                @endif
            </div>
        @endforelse
    </div>
</div>
