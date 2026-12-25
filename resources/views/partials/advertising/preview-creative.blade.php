<div x-show="enabled" class="space-y-1">
    <div class="text-[9px] uppercase tracking-wider text-zinc-400">
        {{ __('Advertisement') }}
    </div>

    <div
        x-bind:style="'aspect-ratio: ' + placements[placement].ratio"
        class="relative flex w-full items-center justify-center
            overflow-hidden rounded-lg bg-rnal/15 text-rnal-dark">

        <template x-if="preview">
            <img :src="preview"
                class="absolute inset-0 size-full object-contain"
                alt="" />
        </template>

        <template x-if="!preview">
            <div class="p-3 text-center">
                <div class="text-[10px] font-medium uppercase tracking-widest">
                    Gaeilge
                </div>
                <div class="text-xl font-bold"
                    x-text="headline || 'Bí linn.'"></div>
            </div>
        </template>
    </div>
</div>
