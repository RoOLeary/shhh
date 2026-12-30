<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

class PodcastCatalogue
{
    private const FEED = 'https://feeds.soundcloud.com/users/soundcloud:users:2461512/sounds.rss';

    private const LIMIT = 20;

    /**
     * Read the latest episodes from the existing SoundCloud feed.
     *
     * A successful snapshot is cached for 10 minutes, and retained if
     * SoundCloud temporarily becomes unavailable.
     */
    public function latest(bool $refresh = false): array
    {
        $url = config('services.podcasts.feed_url', self::FEED);
        $key = 'podcast-catalogue:v1:'.hash('sha256', $url);
        $cached = Cache::get($key);

        if (is_array($cached)) {
            $fresh = ($cached['refreshAfter'] ?? 0) > time();
            $justChecked = ($cached['checkedAt'] ?? 0) > time() - 15;

            if ((! $refresh && $fresh) || $justChecked) {
                return $cached;
            }
        }

        try {
            // Fetch metadata only. Audio is played by the browser on demand.
            $response = Http::accept('application/rss+xml, application/xml, text/xml')
                ->connectTimeout(3)
                ->timeout(8)
                ->get($url)
                ->throw();

            $result = $this->parse($response->body());

            $snapshot = [
                ...$result,
                'fetchedAt' => now()->toIso8601String(),
                'checkedAt' => time(),
                'refreshAfter' => time() + 600,
                'unavailable' => false,
            ];
        } catch (Throwable $exception) {
            report($exception);

            // Never replace a previously successful list with an empty list
            // merely because the external feed is temporarily down.
            $snapshot = [
                'episodes' => $cached['episodes'] ?? [],
                'source' => $cached['source'] ?? 'https://soundcloud.com/rnl',
                'fetchedAt' => $cached['fetchedAt'] ?? null,
                'checkedAt' => time(),
                'refreshAfter' => time() + 60,
                'unavailable' => true,
            ];
        }

        Cache::put($key, $snapshot, now()->addDays(7));

        return $snapshot;
    }

    /**
     * Convert RSS metadata to a small, read-only catalogue.
     *
     * @return array{episodes: array, source: string}
     */
    public function parse(string $body): array
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $rss = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);

            if ($rss === false || ! isset($rss->channel)) {
                throw new RuntimeException('Invalid podcast RSS feed.');
            }

            $channel = $rss->channel;
            $itunes = 'http://www.itunes.com/dtds/podcast-1.0.dtd';

            $channelMeta = $channel->children($itunes);
            $channelImage = isset($channelMeta->image)
                ? $this->webUrl((string) $channelMeta->image->attributes()?->href)
                : null;
            $channelImage ??= $this->webUrl((string) $channel->image->url);

            $episodes = [];

            foreach ($channel->item as $item) {
                $meta = $item->children($itunes);
                $title = trim(html_entity_decode((string) $item->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if ($title === '') {
                    continue;
                }

                $link = $this->webUrl((string) $item->link);
                $audio = isset($item->enclosure)
                    ? $this->webUrl((string) $item->enclosure->attributes()?->url)
                    : null;
                $image = isset($meta->image)
                    ? $this->webUrl((string) $meta->image->attributes()?->href)
                    : null;
                $image ??= $channelImage;
                $guid = trim((string) $item->guid);
                $description = trim(strip_tags(html_entity_decode((string) $item->description, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

                $published = null;

                if (trim((string) $item->pubDate) !== '') {
                    try {
                        $published = new DateTimeImmutable((string) $item->pubDate);
                    } catch (Throwable) {
                        // An individual malformed date should not break the list.
                    }
                }

                $episodes[] = [
                    'id' => hash('sha256', $guid ?: ($link ?: ($audio ?: $title.'|'.$item->pubDate))),
                    'title' => $title,
                    'description' => Str::limit($description, 220),
                    'image' => $image,
                    'href' => $link,
                    'audio' => $audio,
                    'duration' => $this->duration((string) $meta->duration),
                    'publishedAt' => $published?->format(DateTimeInterface::ATOM),
                    'timestamp' => $published?->getTimestamp() ?? 0,
                ];
            }

            // Most recent first, regardless of the ordering in the RSS feed.
            usort($episodes, fn (array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);

            $unique = collect($episodes)->unique('id')->take(self::LIMIT)->values()->all();

            return [
                'episodes' => $unique,
                'source' => $this->webUrl((string) $channel->link) ?? 'https://soundcloud.com/rnl',
            ];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function webUrl(string $value): ?string
    {
        $value = trim($value);

        return filter_var($value, FILTER_VALIDATE_URL)
            && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true)
                ? $value
                : null;
    }

    private function duration(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            $seconds = (int) $value;
            $hours = intdiv($seconds, 3600);
            $minutes = intdiv($seconds % 3600, 60);

            return $hours > 0
                ? sprintf('%d:%02d:%02d', $hours, $minutes, $seconds % 60)
                : sprintf('%d:%02d', $minutes, $seconds % 60);
        }

        if (! preg_match('/^\d{1,3}:\d{2}(:\d{2})?$/', $value)) {
            return null;
        }

        return substr_count($value, ':') === 2
            ? preg_replace('/^00:/', '', $value, 1)
            : $value;
    }
}
