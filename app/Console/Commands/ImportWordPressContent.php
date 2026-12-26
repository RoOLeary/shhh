<?php

namespace App\Console\Commands;

use App\Models\Programme;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportWordPressContent extends Command
{
    protected $signature = 'rnal:wordpress:import
                            {--apply : Write changes to the database}';

    protected $description =
        'Import missing WordPress programme editorial content';

    public function handle(): int
    {
        $root = database_path('imports');

        $source = json_decode(
            file_get_contents("$root/rnal-wordpress-content.json"),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $mapping = collect(json_decode(
            file_get_contents("$root/wordpress-reconciliation.json"),
            true,
            512,
            JSON_THROW_ON_ERROR
        ))->keyBy('slug');

        $identities = collect(json_decode(
            file_get_contents("$root/laravel-programmes-production.json"),
            true,
            512,
            JSON_THROW_ON_ERROR
        ))->keyBy('id');

        $apply = $this->option('apply');

        $stats = [
            'programmes_updated' => 0,
            'descriptions' => 0,
            'excerpts' => 0,
            'unchanged' => 0,
            'unmatched' => 0,
        ];

        DB::transaction(function () use (
            $source, $mapping, $identities, $apply, &$stats
        ) {
            foreach ($source['programmes'] as $item) {
                $match = $mapping->get($item['slug']);

                if (
                    !$match ||
                    $match['status'] !== 'matched' ||
                    empty($match['laravel_id'])
                ) {
                    $stats['unmatched']++;
                    $this->warn("Skipped: {$item['title']}");
                    continue;
                }

                $programme = Programme::findOrFail(
                    $match['laravel_id']
                );

                $translation = $programme->translations()
                    ->where('locale', 'ga')
                    ->firstOrFail();

                $identity = $identities->get($programme->id);

                $expectedSlug = collect(
                    $identity['translations'] ?? []
                )->firstWhere('locale', 'ga')['slug'] ?? null;

                if ($translation->slug !== $expectedSlug) {
                    throw new \RuntimeException(
                        "Identity mismatch: programme {$programme->id}"
                    );
                }

                $changes = [];

                foreach (['description', 'excerpt'] as $field) {
                    $value = trim(html_entity_decode(
                        $item[$field] ?? '',
                        ENT_QUOTES | ENT_HTML5,
                        'UTF-8'
                    ));

                    if (
                        trim((string) $translation->{$field}) === ''
                        && $value !== ''
                    ) {
                        $changes[$field] = $value;
                        $stats[$field === 'description'
                            ? 'descriptions'
                            : 'excerpts']++;
                    }
                }

                if (!$changes) {
                    $stats['unchanged']++;
                    continue;
                }

                $stats['programmes_updated']++;

                $fields = implode(', ', array_keys($changes));

                $this->info(
                    "#{$programme->id} {$translation->title}: {$fields}"
                );

                if ($apply) {
                    $translation->forceFill($changes)->save();
                }
            }
        });

        $this->newLine();

        $this->table(
            ['Metric', 'Count'],
            collect($stats)->map(
                fn ($value, $key) => [$key, $value]
            )->values()->all()
        );

        $this->info($apply
            ? 'Import complete.'
            : 'Dry run complete. No database changes.'
        );

        return self::SUCCESS;
    }
}
