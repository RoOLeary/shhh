@php
    $weather = app(\App\Services\DashboardWeather::class)->current();
    $firstName = \Illuminate\Support\Str::before(auth()->user()->name, ' ');
    $locale = app()->getLocale();

    $code = $weather['weather_code'] ?? null;

    $condition = match (true) {
        $code === null => 'Weather unavailable',
        $code === 0 => 'Clear skies',
        $code <= 2 => 'Partly cloudy',
        $code === 3 => 'Overcast',
        $code <= 48 => 'Fog',
        $code <= 57 => 'Drizzle',
        $code <= 67 => 'Rain',
        $code <= 77 => 'Snow',
        $code <= 82 => 'Rain showers',
        $code <= 86 => 'Snow showers',
        default => 'Thunderstorms',
    };

    $weatherIcon = match (true) {
        $code === 0 => 'sun',
        $code !== null && $code <= 2 => 'cloud',
        default => 'cloud',
    };
@endphp

<flux:card>
    <div
        class="flex flex-wrap items-center justify-between gap-6"
        x-data="{
            clock: '',
            date: '',
            greeting: '',
            timer: null,
            locale: @js($locale),
            greetings: @js([
                __('Good morning'),
                __('Good afternoon'),
                __('Good evening'),
            ]),
            update() {
                const now = new Date();
                const timezone = 'Europe/Dublin';
                const locale = this.locale === 'ga' ? 'ga-IE' : 'en-IE';

                const hour = Number(new Intl.DateTimeFormat('en-GB', {
                    timeZone: timezone,
                    hour: '2-digit',
                    hourCycle: 'h23'
                }).format(now));

                this.greeting = this.greetings[
                    hour < 12 ? 0 : hour < 18 ? 1 : 2
                ];

                this.clock = new Intl.DateTimeFormat(locale, {
                    timeZone: timezone,
                    hour: '2-digit',
                    minute: '2-digit',
                    hourCycle: 'h23'
                }).format(now);

                if (this.locale === 'ga') {
                    const weekdays = {
                        Sunday: 'Dé Domhnaigh',
                        Monday: 'Dé Luain',
                        Tuesday: 'Dé Máirt',
                        Wednesday: 'Dé Céadaoin',
                        Thursday: 'Déardaoin',
                        Friday: 'Dé hAoine',
                        Saturday: 'Dé Sathairn'
                    };

                    const months = [
                        'Eanáir',
                        'Feabhra',
                        'Márta',
                        'Aibreán',
                        'Bealtaine',
                        'Meitheamh',
                        'Iúil',
                        'Lúnasa',
                        'Meán Fómhair',
                        'Deireadh Fómhair',
                        'Samhain',
                        'Nollaig'
                    ];

                    const parts = Object.fromEntries(
                        new Intl.DateTimeFormat('en-GB', {
                            timeZone: timezone,
                            weekday: 'long',
                            day: 'numeric',
                            month: 'numeric',
                            year: 'numeric'
                        }).formatToParts(now).map(
                            part => [part.type, part.value]
                        )
                    );

                    this.date = weekdays[parts.weekday]
                        + ', ' + parts.day
                        + ' ' + months[Number(parts.month) - 1]
                        + ' ' + parts.year;
                } else {
                    this.date = new Intl.DateTimeFormat('en-IE', {
                        timeZone: timezone,
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    }).format(now);
                }
            },
            init() {
                this.update();
                this.timer = setInterval(() => this.update(), 1000);
            },
            destroy() {
                clearInterval(this.timer);
            }
        }"
    >
        <div class="space-y-2">
            <flux:heading size="xl" style="color: var(--color-rnal);">
                <span x-text="greeting"></span>,
                {{ $firstName }}!
            </flux:heading>

            <flux:text x-text="date"></flux:text>

            <div
                class="text-3xl font-semibold tabular-nums"
                x-text="clock"
            ></div>
        </div>

        <div class="flex items-center gap-4">
            <flux:icon
                :name="$weatherIcon"
                class="size-10 text-zinc-400"
            />

            <div class="text-right">
                <div class="text-3xl font-semibold">
                    @if(isset($weather['temperature_2m']))
                        {{ round($weather['temperature_2m']) }}°C
                    @else
                        —
                    @endif
                </div>

                <flux:text>{{ __('Dublin') }}</flux:text>
                <flux:text size="sm">{{ __($condition) }}</flux:text>

                <a
                    href="https://open-meteo.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-xs text-zinc-500"
                >
                    Open-Meteo
                </a>
            </div>
        </div>
    </div>
</flux:card>
