<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PostHogService
{
    public function configured(string $platform): bool
    {
        return in_array($platform, ['web', 'app'], true)
            && filled(config("services.posthog.projects.{$platform}"))
            && filled(config('services.posthog.api_key'));
    }

    public function audience(int $days = 1): array
    {
        if (!in_array($days, [1, 7, 30], true)) {
            throw new \InvalidArgumentException('Invalid analytics period.');
        }

        $now = \Carbon\CarbonImmutable::now('Europe/Dublin');
        $start = $now->startOfDay()->subDays($days - 1);
        $from = $start->utc()->toDateTimeString();

        $format = $days === 1 ? '%H' : '%Y-%m-%d';
        $data = [];

        foreach (['web', 'app'] as $platform) {
            $view = $platform === 'web' ? '$pageview' : '$screen';

            $live = "event = 'playback_started'
                AND properties.media_kind = 'live'
                AND properties.environment IN ('development', 'production')";

            $podcast = "event = 'playback_started'
                AND properties.media_kind = 'episode'
                AND properties.environment IN ('development', 'production')";

            $where = "FROM events
                WHERE timestamp >= toDateTime('{$from}', 'UTC')
                AND timestamp <= now()
                AND event IN ('{$view}', 'playback_started')";

            $totals = $this->query($platform, "
                SELECT
                    countDistinctIf(distinct_id, event = '{$view}'),
                    countIf(event = '{$view}'),
                    countIf({$live}),
                    countIf({$podcast})
                {$where}
            ")[0] ?? [0, 0, 0, 0];

            $rows = $this->query($platform, "
                SELECT
                    formatDateTime(
                        toTimeZone(timestamp, 'Europe/Dublin'),
                        '{$format}'
                    ) AS bucket,
                    countIf(event = '{$view}'),
                    countIf({$live})
                {$where}
                GROUP BY bucket
                ORDER BY bucket
            ");

            $data[$platform] = [
                'visitors' => (int) $totals[0],
                'views' => (int) $totals[1],
                'live' => (int) $totals[2],
                'podcasts' => (int) $totals[3],
                'series' => collect($rows)->keyBy(0)->all(),
            ];
        }

        $series = [];
        $length = $days === 1 ? $now->hour + 1 : $days;

        for ($i = 0; $i < $length; $i++) {
            $date = $start->addDays($i);

            $key = $days === 1
                ? sprintf('%02d', $i)
                : $date->format('Y-m-d');

            $web = $data['web']['series'][$key] ?? [];
            $app = $data['app']['series'][$key] ?? [];

            $series[] = [
                'label' => $days === 1
                    ? "{$key}:00"
                    : $date->format('j M'),
                'web_views' => (int) ($web[1] ?? 0),
                'app_views' => (int) ($app[1] ?? 0),
                'web_live' => (int) ($web[2] ?? 0),
                'app_live' => (int) ($app[2] ?? 0),
            ];
        }

        $data['series'] = $series;

        return $data;
    }

    public function query(string $platform, string $query): array
    {
        if (!$this->configured($platform)) {
            throw new RuntimeException(
                "PostHog is not configured for {$platform}."
            );
        }

        $host = rtrim(config('services.posthog.host'), '/');
        $project = config("services.posthog.projects.{$platform}");

        return Cache::remember(
            'posthog:'.hash('sha256', $host.$project.$query),
            now()->addMinutes(5),
            function () use ($host, $project, $query) {
                $response = Http::acceptJson()
                    ->withToken(config('services.posthog.api_key'))
                    ->connectTimeout(3)
                    ->timeout(10)
                    ->post(
                        "{$host}/api/projects/{$project}/query/",
                        [
                            'query' => [
                                'kind' => 'HogQLQuery',
                                'query' => $query,
                            ],
                        ]
                    )
                    ->throw();

                $results = $response->json('results');

                if (!is_array($results)) {
                    throw new RuntimeException(
                        'Invalid PostHog response.'
                    );
                }

                return $results;
            }
        );
    }
}
