<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\PostTranslation;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ImportWordPressNews extends Command
{
    protected $signature = 'rnal:news:import
                            {--apply : Write content and media}';

    protected $description =
        'Import historical WordPress news into the AMS';

    private array $media = [];

    public function handle(): int
    {
        $source = database_path(
            'imports/rnal-wordpress-news.json'
        );

        $posts = collect(json_decode(
            file_get_contents($source),
            true,
            512,
            JSON_THROW_ON_ERROR
        ))->keyBy('id');

        $apply = (bool) $this->option('apply');

        $groups = [];

        foreach ($posts as $id => $item) {
            if (in_array($id, [4684, 4685, 4630])) {
                continue;
            }

            $groups[] = $id === 4621
                ? ['ga' => $item, 'en' => $posts->get(4630)]
                : ['ga' => $item];
        }

        $stats = [
            'articles' => 0,
            'translations' => 0,
            'existing' => 0,
            'media' => 0,
        ];

        foreach ($groups as $translations) {
            $primary = $translations['ga'];

            $ids = collect($translations)->pluck('id');

            $existing = PostTranslation::whereIn(
                'wordpress_id', $ids
            )->get();

            if ($existing->isNotEmpty()) {
                if ($existing->count() !== $ids->count()
                    || $existing->pluck('post_id')->unique()->count() !== 1) {
                    throw new \RuntimeException(
                        'Partial or conflicting import: '.$ids->implode(', ')
                    );
                }

                $stats['existing']++;
                $this->line("Skipped existing: {$primary['id']}");
                continue;
            }

            $prepared = [];
            $featuredPath = null;

            foreach ($translations as $locale => $item) {
                $media = $item['_embedded']['wp:featuredmedia'][0] ?? [];

                $imageUrl = $media['source_url'] ?? null;

                $content = $this->cleanHtml(
                    $item['content']['rendered'] ?? '',
                    $apply
                );

                if ($imageUrl) {
                    $path = $this->migrateMedia($imageUrl, $apply);

                    if (str_ends_with(strtolower($path), '.pdf')) {
                        $url = $this->mediaUrl($path);

                        $content .= '<p><a href="'
                            .htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
                            .'">Póstaer (PDF)</a></p>';
                    } else {
                        $featuredPath ??= $path;
                    }
                }

                $prepared[$locale] = [
                    'locale' => $locale,
                    'wordpress_id' => $item['id'],
                    'title' => $this->plainText(
                        $item['title']['rendered']
                    ),
                    'slug' => $item['slug'],
                    'excerpt' => $this->plainText(
                        $item['excerpt']['rendered'] ?? ''
                    ) ?: null,
                    'content' => $content,
                    'image_alt' => $media['alt_text'] ?? null,
                ];

                $this->line(sprintf(
                    '[%s] #%d %s (%d → %d bytes)',
                    $locale,
                    $item['id'],
                    $prepared[$locale]['title'],
                    strlen($item['content']['rendered'] ?? ''),
                    strlen($content)
                ));

                $stats['translations']++;
            }

            if ($apply) {
                DB::transaction(function () use (
                    $primary, $prepared, $featuredPath, $translations
                ) {
                    $category = $this->newsCategory();

                    $post = Post::create([
                        'status' => 'published',
                        'published_at' => CarbonImmutable::parse(
                            $primary['date_gmt'], 'UTC'
                        ),
                        'featured_image_path' => $featuredPath,
                    ]);

                    foreach ($prepared as $translation) {
                        $post->translations()->create($translation);
                    }

                    $post->categories()->attach($category->id);

                    foreach ($translations as $item) {
                        if (in_array(803, $item['tags'] ?? [])) {
                            $post->tags()->syncWithoutDetaching([
                                $this->newsTag()->id,
                            ]);
                        }
                    }
                });
            }

            $stats['articles']++;
        }

        $stats['media'] = count($this->media);

        $this->newLine();

        $this->table(
            ['Metric', 'Count'],
            collect($stats)->map(
                fn ($value, $key) => [$key, $value]
            )->values()->all()
        );

        $this->info('Deferred to Pages: 4684, 4685');

        $this->info($apply
            ? 'News import complete.'
            : 'Dry run complete. No database or media writes.');

        return self::SUCCESS;
    }

    private function newsCategory(): PostCategory
    {
        $category = PostCategory::whereHas(
            'translations',
            fn ($query) => $query
                ->where('locale', 'ga')
                ->where('slug', 'nuacht')
        )->first() ?? PostCategory::create();

        foreach ([
            'ga' => ['Nuacht', 'nuacht'],
            'en' => ['News', 'news'],
        ] as $locale => [$name, $slug]) {
            $category->translations()->firstOrCreate(
                ['locale' => $locale],
                compact('name', 'slug')
            );
        }

        return $category;
    }

    private function newsTag(): PostTag
    {
        $tag = PostTag::whereHas(
            'translations',
            fn ($query) => $query
                ->where('locale', 'ga')
                ->where('slug', 'nuacht')
        )->first() ?? PostTag::create();

        $tag->translations()->firstOrCreate(
            ['locale' => 'ga'],
            ['name' => 'nuacht', 'slug' => 'nuacht']
        );

        return $tag;
    }

    private function plainText(string $html): string
    {
        return trim(html_entity_decode(
            strip_tags($html),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        ));
    }

    private function cleanHtml(
        string $html,
        bool $apply
    ): string {
        $doc = new DOMDocument('1.0', 'UTF-8');

        $doc->loadHTML(
            '<!DOCTYPE html><html><head>'
            .'<meta charset="UTF-8"></head><body>'
            .$html.'</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );

        $xpath = new DOMXPath($doc);

        $allowed = [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            'ul', 'ol', 'li', 'blockquote',
            'a', 'img', 'figure', 'figcaption',
            'table', 'thead', 'tbody', 'tfoot',
            'tr', 'td', 'th', 'caption',
            'hr', 'sup', 'sub', 'pre', 'code',
        ];

        $discard = [
            'script', 'style', 'iframe', 'object',
            'embed', 'form', 'input', 'button',
            'noscript', 'svg', 'template',
        ];

        foreach ($xpath->query('//body//*') as $node) {
            if (in_array($node->nodeName, $discard)) {
                $node->parentNode?->removeChild($node);
            }
        }

        $nodes = iterator_to_array(
            $xpath->query('//body//*')
        );

        foreach (array_reverse($nodes) as $node) {
            if (!$node instanceof DOMElement || !$node->parentNode) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if ($tag === 'div') {
                $hasBlocks = false;

                foreach ($node->childNodes as $child) {
                    if ($child instanceof DOMElement
                        && in_array($child->tagName, [
                            'p', 'div', 'section', 'ul', 'ol',
                            'table', 'blockquote', 'figure',
                            'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
                        ])) {
                        $hasBlocks = true;
                        break;
                    }
                }

                if (!$hasBlocks) {
                    $paragraph = $doc->createElement('p');

                    while ($node->firstChild) {
                        $paragraph->appendChild($node->firstChild);
                    }

                    $node->parentNode->replaceChild(
                        $paragraph, $node
                    );

                    $node = $paragraph;
                    $tag = 'p';
                }
            }

            if (!in_array($tag, $allowed)) {
                while ($node->firstChild) {
                    $node->parentNode->insertBefore(
                        $node->firstChild, $node
                    );
                }

                $node->parentNode->removeChild($node);
                continue;
            }

            $attributes = match ($tag) {
                'a' => ['href', 'title'],
                'img' => ['src', 'alt', 'title'],
                'td', 'th' => ['colspan', 'rowspan'],
                default => [],
            };

            foreach (iterator_to_array($node->attributes) as $attr) {
                if (!in_array($attr->name, $attributes)) {
                    $node->removeAttribute($attr->name);
                }
            }

            $urlAttribute = match ($tag) {
                'a' => 'href',
                'img' => 'src',
                default => null,
            };

            if ($urlAttribute && $node->hasAttribute($urlAttribute)) {
                $url = trim($node->getAttribute($urlAttribute));

                if (!preg_match('~^(https?://|mailto:|tel:|#)~i', $url)
                    || preg_match('/[\x00-\x20\x7f]/', $url)) {
                    $node->removeAttribute($urlAttribute);
                    continue;
                }

                if ($this->isStationMedia($url)) {
                    $path = $this->migrateMedia($url, $apply);

                    $node->setAttribute(
                        $urlAttribute,
                        $this->mediaUrl($path)
                    );
                }
            }

            if ($tag === 'p'
                && trim(str_replace("\u{00A0}", ' ', $node->textContent)) === ''
                && $node->getElementsByTagName('img')->length === 0) {
                $node->parentNode?->removeChild($node);
            }
        }

        $body = $doc->getElementsByTagName('body')->item(0);

        $result = '';

        foreach ($body->childNodes as $child) {
            $result .= $doc->saveHTML($child);
        }

        return trim($result);
    }

    private function isStationMedia(string $url): bool
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https'
            && in_array($parts['host'] ?? '', [
                'www.raidionalife.ie',
                'raidionalife.ie',
            ])
            && !isset($parts['user'], $parts['pass'])
            && !isset($parts['port'])
            && preg_match(
                '~^/(wp-content/uploads|docs)/~',
                $parts['path'] ?? ''
            );
    }

    private function mediaUrl(string $path): string
    {
        return Storage::disk(
            config('filesystems.media_disk', 'public')
        )->url($path);
    }

    private function migrateMedia(
        string $url,
        bool $apply
    ): string {
        if (isset($this->media[$url])) {
            return $this->media[$url];
        }

        if (!$this->isStationMedia($url)) {
            throw new \RuntimeException(
                "Unexpected media URL: {$url}"
            );
        }

        $filename = basename(
            rawurldecode(parse_url($url, PHP_URL_PATH))
        );

        $filename = preg_replace(
            '/[^a-zA-Z0-9._-]/', '-', $filename
        );

        $extension = strtolower(
            pathinfo($filename, PATHINFO_EXTENSION)
        );

        if (!in_array($extension, [
            'jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf',
        ])) {
            throw new \RuntimeException(
                "Unsupported media type: {$url}"
            );
        }

        $path = 'news/'.substr(sha1($url), 0, 12)
            .'-'.$filename;

        $this->line("  Media: {$path}");

        if ($apply) {
            $disk = Storage::disk(
                config('filesystems.media_disk', 'public')
            );

            if (!$disk->exists($path)) {
                $response = Http::timeout(60)
                    ->connectTimeout(15)
                    ->withoutRedirecting()
                    ->get($url);

                if (!$response->successful()) {
                    throw new \RuntimeException(
                        "Media download failed: {$url}"
                    );
                }

                $bytes = $response->body();

                $mime = (new \finfo(FILEINFO_MIME_TYPE))
                    ->buffer($bytes);

                $valid = match ($extension) {
                    'pdf' => $mime === 'application/pdf',
                    'jpg', 'jpeg' => $mime === 'image/jpeg',
                    'png' => $mime === 'image/png',
                    'webp' => $mime === 'image/webp',
                    'gif' => $mime === 'image/gif',
                    default => false,
                };

                if (!$valid || strlen($bytes) > 25 * 1024 * 1024) {
                    throw new \RuntimeException(
                        "Invalid media payload: {$url}"
                    );
                }

                if (!$disk->put($path, $bytes)) {
                    throw new \RuntimeException(
                        "Media write failed: {$path}"
                    );
                }
            }
        }

        return $this->media[$url] = $path;
    }
}
