<?php

namespace App\Services\Broadcasting;

use App\Models\ScheduleSlot;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class BroadcastCalendar
{
    public const TIMEZONE = 'Europe/Dublin';

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    public function weekStart(?string $date = null): CarbonImmutable
    {
        return ($date
            ? CarbonImmutable::parse($date, self::TIMEZONE)
            : $this->now()
        )->startOfWeek(CarbonInterface::MONDAY);
    }

    public function day(string $date): Collection
    {
        $day = CarbonImmutable::parse(
            $date,
            self::TIMEZONE
        )->startOfDay();

        return ScheduleSlot::query()
            ->where('is_active', true)
            ->where('frequency', 'weekly')
            ->where('day_of_week', $day->dayOfWeekIso)
            ->whereHas('programme', fn ($query) =>
                $query->where('status', 'published')
            )
            ->where(fn ($query) =>
                $query->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $day->toDateString())
            )
            ->where(fn ($query) =>
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $day->toDateString())
            )
            ->with('programme.translations')
            ->orderBy('starts_at')
            ->get()
            ->map(function ($slot) use ($day) {
                $start = CarbonImmutable::parse(
                    $day->toDateString().' '.$slot->starts_at,
                    self::TIMEZONE
                );

                $end = CarbonImmutable::parse(
                    $day->toDateString().' '.$slot->ends_at,
                    self::TIMEZONE
                );

                if ($end->lessThan($start)) {
                    $end = $end->addDay();
                }

                return [
                    'id' => $slot->id,
                    'occurrence_key' => $slot->id.'-'.$day->toDateString(),
                    'programme_id' => $slot->programme_id,
                    'date' => $day->toDateString(),
                    'day_of_week' => $day->dayOfWeekIso,
                    'starts_at' => $start->toIso8601String(),
                    'ends_at' => $end->toIso8601String(),
                    'broadcast_type' => $slot->broadcast_type,
                    'programme' => $slot->programme,
                ];
            });
    }

    public function week(?string $date = null): Collection
    {
        $start = $this->weekStart($date);

        return collect(range(0, 6))->map(function ($offset) use ($start) {
            $day = $start->addDays($offset);

            return [
                'date' => $day->toDateString(),
                'day_of_week' => $day->dayOfWeekIso,
                'is_today' => $day->isSameDay($this->now()),
                'broadcasts' => $this->day($day->toDateString()),
            ];
        });
    }

    public function nowAndNext(): array
    {
        $now = $this->now();

        $broadcasts = collect(range(-1, 7))
            ->flatMap(fn ($offset) =>
                $this->day($now->addDays($offset)->toDateString())
            )
            ->sortBy(fn ($broadcast) =>
                CarbonImmutable::parse($broadcast['starts_at'])->timestamp
            )
            ->values();

        return [
            'now' => $broadcasts->first(fn ($broadcast) =>
                CarbonImmutable::parse($broadcast['starts_at'])->lte($now)
                && CarbonImmutable::parse($broadcast['ends_at'])->gt($now)
            ),
            'next' => $broadcasts->first(fn ($broadcast) =>
                CarbonImmutable::parse($broadcast['starts_at'])->gt($now)
            ),
            'upcoming' => $broadcasts->filter(fn ($broadcast) =>
                CarbonImmutable::parse($broadcast['starts_at'])->gt($now)
            )->take(4)->values(),

        ];
    }
}
