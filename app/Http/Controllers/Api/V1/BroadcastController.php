<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Programme;
use App\Models\ScheduleSlot;

class BroadcastController extends Controller
{
    private function programmes()
    {
        return Programme::query()
            ->where('status', 'published')
            ->with('translations');
    }

    private function slots()
    {
        return ScheduleSlot::query()
            ->where('is_active', true)
            ->whereHas('programme', fn ($query) =>
                $query->where('status', 'published')
            )
            ->with('programme.translations')
            ->orderBy('day_of_week')
            ->orderBy('starts_at');
    }

    public function programmesIndex()
    {
        return response()->json([
            'data' => $this->programmes()->get(),
        ]);
    }

    public function programmeShow(int $id)
    {
        return response()->json([
            'data' => $this->programmes()
                ->findOrFail($id),
        ]);
    }

    public function programmeSchedule(int $id)
    {
        $programme = $this->programmes()->findOrFail($id);

        return response()->json([
            'data' => $this->slots()
                ->where('programme_id', $programme->id)
                ->get(),
        ]);
    }

    public function scheduleIndex()
    {
        return response()->json([
            'timezone' => 'Europe/Dublin',
            'data' => $this->slots()->get(),
        ]);
    }

    public function scheduleDay(int $day)
    {
        abort_unless($day >= 1 && $day <= 7, 404);

        return response()->json([
            'timezone' => 'Europe/Dublin',
            'day_of_week' => $day,
            'data' => $this->slots()
                ->where('day_of_week', $day)
                ->get(),
        ]);
    }
}
