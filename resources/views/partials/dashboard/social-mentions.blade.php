<flux:card class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg">
                {{ __('Social mentions') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Across social platforms') }}
            </flux:subheading>
        </div>

        <flux:icon.chat-bubble-left-right class="size-5 text-zinc-400" />
    </div>

    @foreach([
        [
            'É',
            '@eisteoir',
            'Cogar',
            'Ceol den scoth ar @raidionalife ar maidin! 🎶',
            '12 minutes ago'
        ],
        [
            'M',
            '@sampla',
            'Instagram',
            'Ag éisteacht le Raidió na Life ar an mbealach chun na hoibre.',
            '38 minutes ago'
        ],
        [
            'C',
            '@ceol',
            'Cogar',
            "Nollaig shona d'fhoireann Raidió na Life!",
            '1 hour ago'
        ],
    ] as [$initial, $username, $platform, $message, $time])

        <div class="flex items-start gap-3 border-b border-zinc-200 pb-4 last:border-0 dark:border-zinc-800">

            <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-sm font-semibold dark:bg-zinc-800">
                {{ $initial }}
            </div>

            <div class="min-w-0 flex-1 space-y-2">

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-medium">
                        {{ $username }}
                    </span>

                    <flux:badge size="sm"
                        :color="$platform === 'Cogar' ? 'green' : 'zinc'">
                        {{ $platform }}
                    </flux:badge>
                </div>

                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                    {{ $message }}
                </p>

                <div class="text-xs text-zinc-500">
                    {{ __($time) }}
                </div>

            </div>
        </div>

    @endforeach

    <flux:button variant="ghost"
        icon-trailing="arrow-right"
        class="w-full"
        disabled>
        {{ __('View all mentions') }}
    </flux:button>

</flux:card>
