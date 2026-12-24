<div class="rounded-xl border border-zinc-800 bg-zinc-950 p-6 text-white">

    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="relative flex size-2.5">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-500 opacity-50"></span>
                <span class="relative inline-flex size-2.5 rounded-full bg-red-500"></span>
            </span>

            <span class="text-xs font-semibold uppercase tracking-widest text-red-400">
                {{ __('On air') }}
            </span>
        </div>

        <span class="text-xs text-zinc-400">
            Raidió na Life · 106.4 FM
        </span>
    </div>

    <div class="my-8 flex items-center gap-5">
        <div class="flex size-24 shrink-0 items-center justify-center rounded-xl bg-zinc-800">
            <flux:icon.radio class="size-10 text-zinc-400" />
        </div>

        <div class="min-w-0">
            <div class="text-xs uppercase tracking-wider text-zinc-400">
                {{ __('Current programme') }}
            </div>

            <h2 class="mt-1 text-2xl font-semibold">
                Maidin na Life
            </h2>

            <p class="mt-1 text-sm text-zinc-300">
                08:00 – 10:00
            </p>

            <p class="mt-1 text-xs text-zinc-500">
                {{ __('42 minutes remaining') }}
            </p>
        </div>
    </div>

    <div class="h-1.5 overflow-hidden rounded-full bg-zinc-800">
        <div class="h-full w-[65%] rounded-full bg-red-500"></div>
    </div>

    <div class="mt-2 flex justify-between text-xs text-zinc-500">
        <span>08:00</span>
        <span>10:00</span>
    </div>

    <div class="mt-6 flex items-center justify-between border-t border-zinc-800 pt-5">
        <div class="flex items-center gap-3">
            <flux:icon.users class="size-6 text-zinc-400" />

            <div>
                <div class="text-xl font-semibold tabular-nums">128</div>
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
