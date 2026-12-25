<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DashboardWeather
{
    public function current(): ?array
    {
        try {
            return Cache::remember('dashboard.weather.dublin', 900, function () {
                return Http::connectTimeout(2)
                    ->timeout(3)
                    ->get('https://api.open-meteo.com/v1/forecast', [
                        'latitude' => 53.3498,
                        'longitude' => -6.2603,
                        'current' => 'temperature_2m,weather_code',
                        'timezone' => 'Europe/Dublin',
                    ])
                    ->throw()
                    ->json('current');
            });
        } catch (\Throwable $e) {
            return null;
        }
    }
}
