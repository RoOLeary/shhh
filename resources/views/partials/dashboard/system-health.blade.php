<flux:card class="space-y-4">

    <div class="flex items-center justify-between">
        <flux:heading size="lg">
            {{ __('System health') }}
        </flux:heading>

        <flux:icon.server-stack class="size-5 text-zinc-400" />
    </div>

    @foreach([
        'Live stream',
        'Content API',
        'Website',
        'Podcast feeds',
    ] as $service)

        <div class="flex items-center justify-between gap-3 px-2 py-3">

            <span class="text-sm">{{ __($service) }}</span>

            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-rnal"></span>

                <span class="text-xs text-rnal-dark dark:text-rnal">
                    {{ __('Operational') }}
                </span>
            </div>

        </div>

    @endforeach

</flux:card>
