<?php

use App\Models\Programme;
use App\Models\ScheduleSlot;
use Livewire\Component;
use Carbon\CarbonImmutable;
use App\Services\Broadcasting\BroadcastCalendar;

new class extends Component
{
    public ?int $slotId = null;
    public ?int $programme_id = null;
    public int $day_of_week = 1;
    public string $starts_at = '09:00';
    public string $ends_at = '10:00';
    public string $broadcast_type = 'live';
    public string $notes = '';
    public bool $editing = false;
    public string $weekStart = '';

    public function mount(): void
    {
        $this->weekStart = app(BroadcastCalendar::class)
            ->weekStart()->toDateString();

        $id = (int) request()->query('programme', 0);

        if ($id && Programme::whereKey($id)->exists()) {
            $this->newSlot();
            $this->programme_id = $id;
        }
    }

    public function previousWeek(): void
    {
        $this->weekStart = app(BroadcastCalendar::class)
            ->weekStart($this->weekStart)
            ->subWeek()->toDateString();
    }

    public function nextWeek(): void
    {
        $this->weekStart = app(BroadcastCalendar::class)
            ->weekStart($this->weekStart)
            ->addWeek()->toDateString();
    }

    public function currentWeek(): void
    {
        $this->weekStart = app(BroadcastCalendar::class)
            ->weekStart()->toDateString();
    }

    public function newSlot(int $day = 1, string $time = '09:00'): void
    {
        $this->resetValidation();

        $this->reset([
            'slotId', 'programme_id', 'starts_at',
            'ends_at', 'broadcast_type', 'notes',
        ]);

        $this->day_of_week = $day;
        $this->starts_at = $time;
        $this->ends_at = sprintf(
            '%02d:00',
            min(23, (int) substr($time, 0, 2) + 1)
        );

        if ($time === '23:00') {
            $this->ends_at = '23:59';
        }

        $this->editing = true;
    }

    public function editSlot(int $id): void
    {
        $this->resetValidation();

        $slot = ScheduleSlot::whereHas('programme')->findOrFail($id);

        $this->slotId = $slot->id;
        $this->programme_id = $slot->programme_id;
        $this->day_of_week = $slot->day_of_week;
        $this->starts_at = substr($slot->starts_at, 0, 5);
        $this->ends_at = substr($slot->ends_at, 0, 5);
        $this->broadcast_type = $slot->broadcast_type;
        $this->notes = $slot->notes ?? '';
        $this->editing = true;
    }

    public function saveSlot(): void
    {
        $data = $this->validate([
            'programme_id' => 'required|exists:programmes,id,deleted_at,NULL',
            'day_of_week' => 'required|integer|between:1,7',
            'starts_at' => 'required|date_format:H:i',
            'ends_at' => 'required|date_format:H:i|after:starts_at',
            'broadcast_type' => 'required|in:live,recorded,repeat,off_air',
            'notes' => 'nullable|string|max:2000',
        ]);

        $conflict = ScheduleSlot::query()
            ->whereHas('programme')
            ->where('is_active', true)
            ->where('day_of_week', $this->day_of_week)
            ->when($this->slotId, fn ($query) =>
                $query->where('id', '!=', $this->slotId)
            )
            ->where('starts_at', '<', $this->ends_at . ':00')
            ->where('ends_at', '>', $this->starts_at . ':00')
            ->exists();

        if ($conflict) {
            $this->addError('starts_at', __('This broadcast overlaps an existing slot.'));
            return;
        }

        $data['starts_at'] .= ':00';
        $data['ends_at'] .= ':00';
        $data['frequency'] = 'weekly';
        $data['is_active'] = true;

        if ($this->slotId) {
            ScheduleSlot::whereHas('programme')
                ->findOrFail($this->slotId)->update($data);
        } else {
            ScheduleSlot::create($data);
        }

        $this->editing = false;
        $this->slotId = null;
    }

    public function deleteSlot(): void
    {
        if ($this->slotId) {
            ScheduleSlot::whereHas('programme')
                ->findOrFail($this->slotId)->delete();
        }

        $this->editing = false;
        $this->slotId = null;
    }

    public function with(): array
    {
        $calendar = app(BroadcastCalendar::class);
        $start = $calendar->weekStart($this->weekStart);
        $today = $calendar->now()->toDateString();

        $calendarDates = collect(range(1, 7))
            ->mapWithKeys(fn ($number) => [
                $number => $start->addDays($number - 1),
            ]);

        return [
            'calendarDates' => $calendarDates,
            'calendarStart' => $start,
            'calendarEnd' => $start->addDays(6),
            'todayDate' => $today,
            'programmes' => Programme::with('translations')
                ->whereIn('status', ['draft', 'published'])
                ->get()->sortBy('title'),

            'broadcastSlots' => ScheduleSlot::query()
                ->whereHas('programme')
                ->with('programme.translations')
                ->where('is_active', true)
                ->orderBy('starts_at')
                ->get()
                ->filter(function ($slot) use ($calendarDates) {
                    $date = $calendarDates
                        ->get($slot->day_of_week)?->toDateString();

                    if (!$date || $slot->frequency !== 'weekly') {
                        return false;
                    }

                    return (
                        !$slot->effective_from ||
                        $slot->effective_from->toDateString() <= $date
                    ) && (
                        !$slot->effective_until ||
                        $slot->effective_until->toDateString() >= $date
                    );
                })
                ->groupBy('day_of_week'),

            'days' => [
                1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday',
                4 => 'Thursday', 5 => 'Friday',
                6 => 'Saturday', 7 => 'Sunday',
            ],
        ];
    }
};
?>

<div class="flex w-full flex-col gap-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Programme schedule') }}</flux:heading>
            <flux:text>{{ __('Master weekly schedule') }} · Europe/Dublin</flux:text>
        </div>

        
        <div class="flex flex-wrap items-center gap-2">

            @if(auth()->check())
                <flux:modal.trigger name="schedule-api-inspector" class="rnal-sheet-640">
                    <flux:button icon="code-bracket">
                        {{ __('API Inspector') }}
                    </flux:button>
                </flux:modal.trigger>
            @endif

            <flux:button variant="primary" icon="plus"
            wire:click="newSlot">
            {{ __('Add broadcast slot') }}
        </flux:button>

        </div>

    </div>

    <flux:modal
        name="broadcast-editor"
        variant="flyout"
        position="right"
        wire:model.self="editing" class="rnal-sheet-480">

        <div class="space-y-5">
            <flux:heading size="lg">
                {{ $slotId ? __('Edit broadcast slot') : __('Add broadcast slot') }}
            </flux:heading>

            <flux:select :label="__('Programme')" wire:model="programme_id">
                <flux:select.option value="">
                    {{ __('Select programme') }}
                </flux:select.option>

                @foreach($programmes as $programme)
                    <flux:select.option :value="$programme->id">
                        {{ $programme->title }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:select :label="__('Day of week')" wire:model="day_of_week">
                    @foreach($days as $number => $day)
                        <flux:select.option :value="$number">
                            {{ __($day) }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input type="time"
                    :label="__('Start time')" wire:model="starts_at" />

                <flux:input type="time"
                    :label="__('End time')" wire:model="ends_at" />
            </div>

            <flux:select :label="__('Broadcast type')" wire:model="broadcast_type">
                <flux:select.option value="live">{{ __('Live broadcast') }}</flux:select.option>
                <flux:select.option value="recorded">{{ __('Pre-recorded') }}</flux:select.option>
                <flux:select.option value="repeat">{{ __('Repeat broadcast') }}</flux:select.option>
                <flux:select.option value="off_air">{{ __('Off air') }}</flux:select.option>
            </flux:select>

            <flux:textarea :label="__('Scheduling notes')"
                wire:model="notes" rows="2" />

            @if($errors->any())
                <div class="space-y-1 text-sm text-red-600">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-2">
                @if($slotId)
                    <flux:button variant="danger" icon="trash"
                        wire:click="deleteSlot"
                        wire:confirm="{{ __('Delete this broadcast slot?') }}">
                        {{ __('Delete') }}
                    </flux:button>
                @endif

                <flux:spacer />

                <flux:button wire:click="$set('editing', false)">
                    {{ __('Cancel') }}
                </flux:button>

                <flux:button variant="primary"
                    wire:click="saveSlot"
                    wire:loading.attr="disabled">
                    {{ __('Save') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>

    @if(auth()->check())

        <flux:modal name="schedule-api-inspector"
            variant="flyout"
            position="right"
            data-rnal-sheet
            class="w-full sm:max-w-2xl">

            <div class="space-y-5"
                x-data="{
                    endpoint: '/api/v1/schedule',
                    output: '',
                    status: '',
                    duration: '',
                    loading: false,
                    copied: false,

                    async inspect() {
                        this.loading = true;
                        this.output = '';
                        this.status = '';
                        this.duration = '';
                        const start = performance.now();

                        try {
                            const response = await fetch(this.endpoint, {
                                headers: { Accept: 'application/json' }
                            });

                            this.status = response.status;
                            const body = await response.text();

                            try {
                                this.output = JSON.stringify(JSON.parse(body), null, 2);
                            } catch {
                                this.output = body;
                            }
                        } catch (error) {
                            this.status = 'Error';
                            this.output = error.message;
                        } finally {
                            this.duration = Math.round(performance.now() - start) + ' ms';
                            this.loading = false;
                        }
                    },

                    async copy() {
                        await navigator.clipboard.writeText(this.output);
                        this.copied = true;
                        setTimeout(() => this.copied = false, 1500);
                    }
                }"
                x-on:open.window="
                    if ($event.target === $el.closest('dialog')) inspect()
                ">

                <div>
                    <flux:heading size="xl">
                        {{ __('API Inspector') }}
                    </flux:heading>

                    <flux:subheading>
                        {{ __('Inspect the public broadcasting API.') }}
                    </flux:subheading>
                </div>

                <flux:separator />

                <flux:select x-model="endpoint"
                    :label="__('Endpoint')">

                    <flux:select.option value="/api/v1/schedule">
                        GET /api/v1/schedule
                    </flux:select.option>

                    <flux:select.option value="/api/v1/schedule/today">
                        GET /api/v1/schedule/today
                    </flux:select.option>

                    <flux:select.option value="/api/v1/schedule/week">
                        GET /api/v1/schedule/week
                    </flux:select.option>

                    <flux:select.option value="/api/v1/broadcasts/now">
                        GET /api/v1/broadcasts/now
                    </flux:select.option>

                </flux:select>

                <div class="flex items-center gap-2">
                    <flux:button variant="primary"
                        icon="play"
                        x-on:click="inspect()"
                        x-bind:disabled="loading">
                        {{ __('Send request') }}
                    </flux:button>

                    <flux:button icon="clipboard"
                        x-on:click="copy()"
                        x-bind:disabled="!output">
                        <span x-show="!copied">{{ __('Copy JSON') }}</span>
                        <span x-show="copied">{{ __('Copied') }}</span>
                    </flux:button>
                </div>

                <div class="flex items-center gap-3 text-xs">
                    <span class="rounded-md bg-zinc-100 px-2 py-1
                        font-semibold dark:bg-zinc-800"
                        x-text="status ? 'HTTP ' + status : 'GET'">
                    </span>

                    <span class="text-zinc-500" x-text="duration"></span>

                    <span class="text-zinc-500" x-show="loading">
                        {{ __('Loading...') }}
                    </span>
                </div>

                <div class="rounded-lg border border-zinc-800 bg-zinc-950 p-4">
                    <pre class="max-h-[65vh] overflow-auto whitespace-pre-wrap
                        break-all font-mono text-xs leading-relaxed
                        text-emerald-400"
                        x-text="output || '// JSON response'"></pre>
                </div>

            </div>

        </flux:modal>

    @endif



    <livewire:dashboard.broadcast-now />

    <flux:card class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">

            <div class="flex items-center gap-2">
                <flux:button icon="chevron-left"
                    wire:click="previousWeek" />

                <flux:button wire:click="currentWeek">
                    {{ __('This week') }}
                </flux:button>

                <flux:button icon="chevron-right"
                    wire:click="nextWeek" />
            </div>

            <div class="text-sm font-semibold">
                {{ $calendarStart->locale(app()->getLocale())->translatedFormat('j M') }}
                –
                {{ $calendarEnd->locale(app()->getLocale())->translatedFormat('j M Y') }}
            </div>

        </div>

        <flux:text class="text-xs">
            {{ __('Changes apply to the recurring weekly schedule.') }}
        </flux:text>
    </flux:card>

    <div
        x-data="{
            view: 'week',
            today: '',
            clock: '',
            minutes: 0,
            timer: null,

            updateClock() {
                const parts = new Intl.DateTimeFormat('en-GB', {
                    timeZone: 'Europe/Dublin',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    hourCycle: 'h23'
                }).formatToParts(new Date());

                const values = Object.fromEntries(
                    parts.map(part => [part.type, part.value])
                );

                this.today = values.year + '-' + values.month + '-' + values.day;
                this.clock = values.hour + ':' + values.minute;
                this.minutes = Number(values.hour) * 60 + Number(values.minute);
            },

            isOnAir(date, start, end) {
                return date === this.today
                    && this.clock >= start
                    && this.clock < end;
            },

            scrollToNow(smooth = true) {
                this.$nextTick(() => {
                    const grid = this.$refs.timetable;

                    if (!grid || this.view !== 'week') return;

                    const marker = Array.from(
                        grid.querySelectorAll('[data-calendar-date]')
                    ).find(el => el.dataset.calendarDate === this.today);

                    if (!marker) return;

                    grid.scrollTo({
                        top: Math.max(0, (this.minutes / 60 * 64) - 64),
                        behavior: smooth && !window.matchMedia(
                            '(prefers-reduced-motion: reduce)'
                        ).matches ? 'smooth' : 'auto'
                    });
                });
            },

            init() {
                this.updateClock();
                this.scrollToNow(false);
                this.timer = setInterval(() => this.updateClock(), 1000);
            },

            destroy() {
                clearInterval(this.timer);
            }
        }"
        class="space-y-4">

        <div class="flex flex-wrap items-center gap-2">
            @foreach(['week' => 'Week', 'list' => 'List'] as $key => $label)
                <button type="button"
                    x-on:click="view = '{{ $key }}'"
                    x-bind:class="view === '{{ $key }}'
                        ? 'bg-zinc-900 text-white dark:bg-white dark:text-black'
                        : 'text-zinc-500'"
                    class="rounded-lg px-4 py-2 text-sm font-medium">
                    {{ __($label) }}
                </button>
            @endforeach

            <div class="ml-auto">
                <flux:button
                    size="sm"
                    icon="clock"
                    x-on:click="
                        view = 'week';
                        await $wire.currentWeek();
                        updateClock();
                        scrollToNow();
                    ">
                    {{ __('Go to now') }}
                </flux:button>
            </div>
        </div>

        {{-- Weekly timetable --}}
        <div x-show="view === 'week'"
            x-ref="timetable"
            class="max-h-[70vh] overflow-auto rounded-xl
            border border-zinc-200 dark:border-zinc-700">

            <div class="min-w-[1000px]">

                <div class="sticky top-0 z-30 grid
                    grid-cols-[64px_repeat(7,minmax(0,1fr))]
                    border-b border-zinc-200 bg-white
                    dark:border-zinc-700 dark:bg-zinc-900">
                    <div></div>

                    @foreach($days as $number => $day)
                        @php
                            $date = $calendarDates->get($number);
                            $isToday = $date->toDateString() === $todayDate;
                        @endphp

                        <div @class([
                            'border-l border-zinc-200 p-3 text-center dark:border-zinc-700',
                            'bg-blue-50 dark:bg-blue-950/40' => $isToday,
                        ])>
                            <div class="text-xs font-medium text-zinc-500">
                                {{ __($day) }}
                            </div>

                            <div @class([
                                'mx-auto mt-2 flex size-9 items-center justify-center rounded-full text-lg font-semibold',
                                'bg-blue-600 text-white' => $isToday,
                            ])>
                                {{ $date->format('j') }}
                            </div>

                            <div class="mt-1 text-xs text-zinc-500">
                                {{ $date->locale(app()->getLocale())->translatedFormat('M') }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-[64px_repeat(7,minmax(0,1fr))]">

                    {{-- Hour labels --}}
                    <div>
                        @for($hour = 0; $hour < 24; $hour++)
                            <div class="h-16 px-2 pt-1 text-xs text-zinc-500">
                                {{ sprintf('%02d:00', $hour) }}
                            </div>
                        @endfor
                    </div>

                    @foreach($days as $number => $day)
                        <div data-calendar-date="{{ $calendarDates->get($number)->toDateString() }}"
                            @class([
                            'relative border-l border-zinc-200 dark:border-zinc-700',
                            'bg-blue-50/40 dark:bg-blue-950/10' =>
                                $calendarDates->get($number)->toDateString() === $todayDate,
                        ])>

                            @for($hour = 0; $hour < 24; $hour++)
                                <button type="button"
                                    wire:click="newSlot({{ $number }}, '{{ sprintf('%02d:00', $hour) }}')"
                                    class="group flex h-16 w-full items-center
                                        justify-center border-b border-zinc-100
                                        hover:bg-zinc-50 dark:border-zinc-800
                                        dark:hover:bg-zinc-800">
                                    <flux:icon.plus class="size-4 text-zinc-400
                                        opacity-0 group-hover:opacity-100" />
                                </button>
                            @endfor

                            @foreach($broadcastSlots->get($number, collect()) as $slot)
                                @php
                                    $start = explode(':', $slot->starts_at);
                                    $end = explode(':', $slot->ends_at);

                                    $startMinutes = (int) $start[0] * 60 + (int) $start[1];
                                    $endMinutes = (int) $end[0] * 60 + (int) $end[1];

                                    $top = $startMinutes / 60 * 64;
                                    $height = max(4, ($endMinutes - $startMinutes) / 60 * 64 - 2);

                                    $colour = match($slot->broadcast_type) {
                                        'recorded' => 'bg-violet-100 text-violet-900 border-violet-500 dark:bg-violet-950 dark:text-violet-200',
                                        'repeat' => 'bg-amber-100 text-amber-900 border-amber-500 dark:bg-amber-950 dark:text-amber-200',
                                        'off_air' => 'bg-zinc-200 text-zinc-600 border-zinc-400 dark:bg-zinc-800 dark:text-zinc-400',
                                        default => 'bg-blue-100 text-blue-900 border-blue-500 dark:bg-blue-950 dark:text-blue-200',
                                    };
                                @endphp

                                <button type="button"
                                    wire:key="slot-{{ $slot->id }}"
                                    wire:click="editSlot({{ $slot->id }})"
                                    style="top: {{ $top }}px; height: {{ $height }}px"
                                    x-bind:class="isOnAir(
                                        @js($calendarDates->get($number)->toDateString()),
                                        @js(substr($slot->starts_at, 0, 5)),
                                        @js(substr($slot->ends_at, 0, 5))
                                    ) && @js($slot->programme->status === 'published' && $slot->broadcast_type !== 'off_air')
                                        ? 'ring-2 ring-inset ring-emerald-500'
                                        : ''"
                                    class="absolute inset-x-1 overflow-hidden rounded-md
                                        border-l-4 p-2 text-left text-xs hover:brightness-95
                                        {{ $colour }}">

                                    <div class="font-semibold">
                                        {{ $slot->programme->title }}
                                    </div>

                                    @if($slot->programme->status === 'published' && $slot->broadcast_type !== 'off_air')
                                        <div
                                            x-cloak
                                            x-show="isOnAir(
                                                @js($calendarDates->get($number)->toDateString()),
                                                @js(substr($slot->starts_at, 0, 5)),
                                                @js(substr($slot->ends_at, 0, 5))
                                            )"
                                            class="mt-1 flex items-center gap-1
                                                text-[10px] font-bold uppercase
                                                text-emerald-700 dark:text-emerald-400">
                                            <span class="size-1.5 shrink-0 animate-pulse
                                                rounded-full bg-emerald-500
                                                motion-reduce:animate-none"></span>
                                            {{ __('On air') }}
                                        </div>
                                    @endif

                                    <div class="mt-1 opacity-75">
                                        {{ substr($slot->starts_at, 0, 5) }}
                                        –
                                        {{ substr($slot->ends_at, 0, 5) }}
                                    </div>
                                </button>
                            @endforeach

                            {{-- Current Dublin time --}}
                            @if($calendarDates->get($number)->toDateString() === $todayDate)
                                <div
                                    x-bind:style="'top: ' + (minutes / 60 * 64) + 'px'"
                                    class="pointer-events-none absolute inset-x-0 z-20">

                                    <div class="relative h-px w-full bg-red-500/80">

                                        <span class="absolute -left-[3px] -top-[3px]
                                            size-[7px] rounded-full bg-red-500">
                                        </span>

                                        <span
                                            class="absolute right-2 bottom-1
                                                text-[10px] font-medium
                                                tabular-nums text-red-500"
                                            x-text="clock">
                                        </span>

                                    </div>
                                </div>
                            @endif

                        </div>
                    @endforeach

                </div>
            </div>
        </div>

        {{-- Accessible list alternative --}}
        <div x-show="view === 'list'" x-cloak class="space-y-4">
            @foreach($days as $number => $day)
                <flux:card class="space-y-3">
                    <div class="flex items-center justify-between">
                        <flux:heading>
                            {{ __($day) }},
                            {{ $calendarDates->get($number)->locale(app()->getLocale())->translatedFormat('j M') }}
                        </flux:heading>

                        @if($calendarDates->get($number)->toDateString() === $todayDate)
                            <flux:badge color="blue">{{ __('Today') }}</flux:badge>
                        @endif
                    </div>

                    @forelse($broadcastSlots->get($number, collect()) as $slot)
                        <button type="button"
                            wire:click="editSlot({{ $slot->id }})"
                            x-bind:class="isOnAir(
                                @js($calendarDates->get($number)->toDateString()),
                                @js(substr($slot->starts_at, 0, 5)),
                                @js(substr($slot->ends_at, 0, 5))
                            ) && @js($slot->programme->status === 'published' && $slot->broadcast_type !== 'off_air')
                                ? 'ring-2 ring-inset ring-emerald-500'
                                : ''"
                            class="flex w-full items-center gap-4 rounded-lg
                                p-3 text-left hover:bg-zinc-100 dark:hover:bg-zinc-800">

                            <span class="text-sm text-zinc-500">
                                {{ substr($slot->starts_at, 0, 5) }}
                                –
                                {{ substr($slot->ends_at, 0, 5) }}
                            </span>

                            <span class="flex-1 text-sm font-medium">
                                {{ $slot->programme->title }}
                            </span>

                            @if($slot->programme->status === 'published' && $slot->broadcast_type !== 'off_air')
                                <span
                                    x-cloak
                                    x-show="isOnAir(
                                        @js($calendarDates->get($number)->toDateString()),
                                        @js(substr($slot->starts_at, 0, 5)),
                                        @js(substr($slot->ends_at, 0, 5))
                                    )"
                                    class="flex items-center gap-1.5 text-xs
                                        font-semibold text-emerald-600
                                        dark:text-emerald-400">
                                    <span class="size-2 animate-pulse rounded-full
                                        bg-emerald-500 motion-reduce:animate-none"></span>
                                    {{ __('On air') }}
                                </span>
                            @endif

                            <flux:icon.pencil-square class="size-4 text-zinc-400" />
                        </button>
                    @empty
                        <flux:text>{{ __('No broadcasts scheduled') }}</flux:text>
                    @endforelse

                    <flux:button size="sm" icon="plus"
                        wire:click="newSlot({{ $number }})">
                        {{ __('Add broadcast slot') }}
                    </flux:button>
                </flux:card>
            @endforeach
        </div>
    </div>
</div>
