<?php

namespace App\Http\Controllers\Api;

use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

class HomepageSettingsController
{
    public function __invoke(): JsonResponse
    {
        $settings = SiteSetting::homepage();

        // Disabled slides are never sent to the public frontend.
        $settings['hero']['slides'] = array_values(array_filter(
            $settings['hero']['slides'],
            fn (array $slide) => (bool) ($slide['enabled'] ?? false),
        ));

        return response()->json(['data' => $settings])
            ->header('Cache-Control', 'public, max-age=60');
    }
}
