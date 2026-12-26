<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ExportContent extends Command
{
    protected $signature = 'rnal:export-content
        {--file=storage/app/exports/rnal-content.json}';

    protected $description = 'Export Raidió na Life content';

    public const TABLES = [
        'programmes',
        'programme_categories',
        'programme_translations',
        'programme_category_translations',
        'programme_category',
        'schedule_slots',
        'app_tickers',
        'presenters',
        'presenter_programme',
    ];

    public function handle(): int
    {
        $payload = [
            'format' => 'rnal-content',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'tables' => [],
        ];

        DB::transaction(function () use (&$payload) {
            foreach (self::TABLES as $table) {
                $rows = DB::table($table)->get()->map(
                    fn ($row) => (array) $row
                )->all();

                if ($table === 'app_tickers') {
                    foreach ($rows as &$row) {
                        $row['updated_by'] = null;
                    }

                    unset($row);
                }

                $payload['tables'][$table] = $rows;

                $this->line($table . ': ' . count($rows));
            }
        });

        $path = base_path($this->option('file'));

        File::ensureDirectoryExists(dirname($path));

        File::put($path, json_encode(
            $payload,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
        ));

        $this->info('Content exported to: ' . $path);

        return self::SUCCESS;
    }
}
