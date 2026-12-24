<flux:card class="space-y-5">

    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="lg">
                {{ __('Online listeners today') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Listeners by hour') }}
            </flux:subheading>
        </div>

        <flux:badge color="zinc">
            {{ __('Today') }}
        </flux:badge>
    </div>

    <div class="flex flex-wrap gap-8">
        <div>
            <flux:text>{{ __('Peak listeners') }}</flux:text>
            <div class="mt-1 text-2xl font-semibold tabular-nums">142</div>
        </div>

        <div>
            <flux:text>{{ __('Average listening time') }}</flux:text>
            <div class="mt-1 text-2xl font-semibold tabular-nums">
                24 <span class="text-sm text-zinc-500">min</span>
            </div>
        </div>
    </div>

    <svg viewBox="0 0 640 230" class="w-full" role="img"
        aria-label="{{ __('Illustrative listener statistics') }}">

        <defs>
            <linearGradient id="listener-fill" x1="0" x2="0" y1="0" y2="1">
                <stop offset="0%" stop-color="#10b981" stop-opacity=".2"/>
                <stop offset="100%" stop-color="#10b981" stop-opacity="0"/>
            </linearGradient>
        </defs>

        <g class="stroke-zinc-200 dark:stroke-zinc-800" stroke-width="1">
            <line x1="42" y1="20" x2="620" y2="20"/>
            <line x1="42" y1="75" x2="620" y2="75"/>
            <line x1="42" y1="130" x2="620" y2="130"/>
            <line x1="42" y1="185" x2="620" y2="185"/>
        </g>

        <g class="fill-zinc-500" font-size="10">
            <text x="4" y="24">150</text>
            <text x="4" y="79">100</text>
            <text x="4" y="134">50</text>
            <text x="4" y="189">0</text>
        </g>

        <path
            d="M42 165 L106 172 L170 176 L234 178 L298 174 L362 160 L426 128 L490 90 L554 29 L618 44 L618 185 L42 185 Z"
            fill="url(#listener-fill)"
        />

        <path
            d="M42 165 L106 172 L170 176 L234 178 L298 174 L362 160 L426 128 L490 90 L554 29 L618 44"
            fill="none"
            stroke="#10b981"
            stroke-width="2.5"
            stroke-linejoin="round"
            stroke-linecap="round"
        />

        <circle cx="618" cy="44" r="4" fill="#10b981"/>

        <g class="fill-zinc-500" font-size="10">
            <text x="42" y="211">00:00</text>
            <text x="170" y="211">02:00</text>
            <text x="298" y="211">04:00</text>
            <text x="426" y="211">06:00</text>
            <text x="554" y="211">08:00</text>
        </g>

    </svg>

</flux:card>
