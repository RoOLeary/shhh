<flux:card class="space-y-4">

    <div class="flex items-center justify-between">
        <flux:heading size="lg">
            {{ __('Editorial overview') }}
        </flux:heading>

        <flux:icon.document-text class="size-5 text-zinc-400" />
    </div>

    @foreach([
        ['News drafts', 3, 'news'],
        ['Unpublished programmes', 2, 'shows'],
        ['New podcasts', 4, 'podcasts'],
        ['Page drafts', 2, 'pages'],
    ] as [$label, $count, $route])

        <a href="{{ route($route) }}" wire:navigate
            class="flex items-center justify-between gap-3 rounded-lg px-2 py-3 hover:bg-zinc-100 dark:hover:bg-zinc-800">

            <span class="text-sm">{{ __($label) }}</span>

            <div class="flex items-center gap-3">
                <flux:badge color="zinc">{{ $count }}</flux:badge>
                <flux:icon.chevron-right class="size-4 text-zinc-400" />
            </div>

        </a>

    @endforeach

</flux:card>
