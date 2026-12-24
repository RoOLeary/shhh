<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Broadcasting\BroadcastCalendar;
use Illuminate\Http\Request;

class BroadcastCalendarController extends Controller
{
    public function today(BroadcastCalendar $calendar)
    {
        $date = $calendar->now()->toDateString();

        return response()->json([
            'timezone' => BroadcastCalendar::TIMEZONE,
            'date' => $date,
            'data' => $calendar->day($date),
        ]);
    }

    public function week(Request $request, BroadcastCalendar $calendar)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $start = $calendar->weekStart($validated['date'] ?? null);

        return response()->json([
            'timezone' => BroadcastCalendar::TIMEZONE,
            'week_start' => $start->toDateString(),
            'week_end' => $start->addDays(6)->toDateString(),
            'data' => $calendar->week($start->toDateString()),
        ]);
    }

    public function date(Request $request, BroadcastCalendar $calendar)
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json([
            'timezone' => BroadcastCalendar::TIMEZONE,
            'date' => $validated['date'],
            'data' => $calendar->day($validated['date']),
        ]);
    }

    public function now(BroadcastCalendar $calendar)
    {
        return response()->json([
            'timezone' => BroadcastCalendar::TIMEZONE,
            'timestamp' => $calendar->now()->toIso8601String(),
            'data' => $calendar->nowAndNext(),
        ]);
    }
}
