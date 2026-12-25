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
                    class="mt-1 block text-2xl font-semibold hover:text-[#52a319]">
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

    <div class="mt-6 flex items-center justify-between border-t border-zinc-800 pt-5">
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

        <flux:button
            variant="ghost"
            icon="play"
            class="!text-white"
            disabled>
            {{ __('Listen live') }}
        </flux:button>
    </div>

</div>
