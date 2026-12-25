<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\AppTicker;

class TickerController
{
    public function __invoke()
    {
        $ticker = AppTicker::find(1);

        return response()->json([
            'data' => [
                'is_active' => $ticker?->is_active ?? false,
                'message' => [
                    'ga' => $ticker?->is_active
                        ? $ticker->message_ga : null,
                    'en' => $ticker?->is_active
                        ? ($ticker->message_en ?: $ticker->message_ga)
                        : null,
                ],
                'link_url' => $ticker?->is_active
                    ? $ticker->link_url : null,
                'updated_at' => $ticker?->updated_at?->toIso8601String(),
            ],
        ])->header('Cache-Control', 'no-store');
    }
}
