@php
    $isOffAir = ($current['broadcast_type'] ?? null) === 'off_air';
@endphp

<div class="flex h-full flex-col rounded-xl border border-zinc-800 bg-zinc-950 p-6 text-white">

    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">

            @if($current && !$isOffAir)
                <span class="relative flex size-2.5">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-500 opacity-50"></span>
                    <span class="relative inline-flex size-2.5 rounded-full bg-red-500"></span>
                </span>

                <span class="text-xs font-semibold uppercase tracking-widest text-red-400">
                    {{ __('On air') }}
                </span>
            @else
                <span class="size-2.5 rounded-full bg-zinc-500"></span>

                <span class="text-xs font-semibold uppercase tracking-widest text-zinc-400">
                    {{ $isOffAir ? __('Off air') : __('No scheduled broadcast') }}
                </span>
            @endif

        </div>

        <span class="text-xs text-zinc-400">
            Raidió na Life · 106.4 FM
        </span>
    </div>

    <div class="my-8 flex flex-1 items-center gap-5">
        <div class="flex size-24 shrink-0 items-center justify-center rounded-xl bg-zinc-800">
            <flux:icon.radio class="size-10 text-zinc-400" />
        </div>

        <div class="min-w-0">
            <div class="text-xs uppercase tracking-wider text-zinc-400">
                {{ __('Current programme') }}
            </div>

            @if($current)
                <a
                    href="{{ route('shows.edit', $current['programme_id']) }}"
                    wire:navigate
                    class="mt-1 block text-2xl font-semibold hover:text-rnal">
                    {{ $current['programme']->title }}
                </a>

                <p class="mt-1 text-sm text-zinc-300">
                    {{ $start->format('H:i') }} – {{ $end->format('H:i') }}
                </p>

                <p class="mt-1 text-xs text-zinc-400">
                    {{ __(':minutes minutes remaining', ['minutes' => $remaining]) }}
                </p>
            @else
                <h2 class="mt-1 text-xl font-semibold text-zinc-400">
                    {{ __('No broadcast currently scheduled') }}
                </h2>
            @endif
        </div>
    </div>

    @if($current)
        <div class="h-1.5 overflow-hidden rounded-full bg-zinc-800">
            <div
                @class([
                    'h-full rounded-full transition-all duration-700',
                    'bg-red-500' => !$isOffAir,
                    'bg-zinc-500' => $isOffAir,
                ])
                style="width: {{ $progress }}%">
            </div>
        </div>

        <div class="mt-2 flex justify-between text-xs text-zinc-500">
            <span>{{ $start->format('H:i') }}</span>
            <span>{{ $end->format('H:i') }}</span>
        </div>
    @endif

    <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-zinc-800 pt-5">
        <div class="flex items-center gap-3">
            <flux:icon.users class="size-6 text-zinc-400" />

            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xl font-semibold tabular-nums">128</span>
                    <span class="rounded bg-zinc-800 px-1.5 py-0.5 text-[10px] text-zinc-400">
                        Demo
                    </span>
                </div>

                <div class="text-xs text-zinc-400">
                    {{ __('Live listeners') }}
                </div>
            </div>
        </div>

        <div
            wire:ignore
            x-data="{ playing: false, buffering: false, failed: false }"
            class="flex items-center gap-3">

            <audio
                x-ref="stream"
                preload="none"
                src="https://streams.radiomast.io/71dd35ef-0299-44b5-a2dd-c35ca277d388"
                x-on:play="playing = true; buffering = true; failed = false"
                x-on:playing="playing = true; buffering = false"
                x-on:waiting="buffering = playing"
                x-on:pause="playing = false; buffering = false"
                x-on:error="playing = false; buffering = false; failed = true">
            </audio>

            <button
                type="button"
                aria-label="{{ __('Play or pause live stream') }}"
                x-bind:aria-pressed="playing"
                x-on:click="
                    if ($refs.stream.paused) {
                        failed = false;
                        $refs.stream.play().catch(() => {
                            failed = true;
                            playing = false;
                            buffering = false;
                        });
                    } else {
                        $refs.stream.pause();
                    }
                "
                class="flex size-11 shrink-0 items-center
                       justify-center rounded-full bg-rnal
                       text-white transition-colors hover:opacity-80">

                <span x-show="!playing">
                    <flux:icon.play class="size-5" />
                </span>

                <span x-show="playing" x-cloak>
                    <flux:icon.pause class="size-5" />
                </span>

            </button>

            <div class="min-w-0">
                <div class="text-sm font-semibold text-white">
                    {{ __('Listen live') }}
                </div>

                <div class="flex items-center gap-1.5 text-xs">
                    <span
                        class="size-1.5 rounded-full"
                        x-bind:class="playing && !buffering
                            ? 'bg-rnal'
                            : 'bg-zinc-500'">
                    </span>

                    <span x-show="!playing && !failed"
                          class="text-zinc-400">
                        Raidió na Life
                    </span>

                    <span x-show="playing && buffering"
                          x-cloak class="text-zinc-400">
                        {{ __('Connecting...') }}
                    </span>

                    <span x-show="playing && !buffering"
                          x-cloak class="text-rnal">
                        {{ __('Live stream') }}
                    </span>

                    <span x-show="failed"
                          x-cloak class="text-red-400">
                        {{ __('Stream unavailable') }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2 pl-3">
                <flux:icon.speaker-wave class="size-4 text-zinc-400" />

                <input
                    type="range"
                    min="0"
                    max="1"
                    step="0.05"
                    value="1"
                    aria-label="{{ __('Volume') }}"
                    x-on:input="$refs.stream.volume = Number($event.target.value)"
                    class="w-16 cursor-pointer accent-rnal"
                />
            </div>

        </div>
    </div>

</div>
