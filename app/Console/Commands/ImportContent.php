<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class ImportContent extends Command
{
    protected $signature = 'rnal:import-content
        {file=storage/app/exports/rnal-content.json}
        {--dry-run}
        {--update : Update conflicting existing records}
        {--force}';

    protected $description = 'Import Raidió na Life content';

    public function handle(): int
    {
        $path = base_path($this->argument('file'));
        $dryRun = $this->option('dry-run');
        $allowUpdate = $this->option('update');

        if (! File::exists($path)) {
            $this->error('Import file not found: ' . $path);

            return self::FAILURE;
        }

        try {
            $payload = json_decode(
                File::get($path),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (
                ($payload['format'] ?? null) !== 'rnal-content' ||
                ($payload['version'] ?? null) !== 1
            ) {
                throw new RuntimeException('Invalid export format.');
            }

            foreach (ExportContent::TABLES as $table) {
                if (! isset($payload['tables'][$table]) ||
                    ! is_array($payload['tables'][$table])) {
                    throw new RuntimeException(
                        "Missing table in export: {$table}"
                    );
                }

                if (! Schema::hasTable($table)) {
                    throw new RuntimeException(
                        "Missing database table: {$table}"
                    );
                }
            }

            if (
                ! $dryRun &&
                app()->environment('production') &&
                ! $this->option('force') &&
                ! $this->confirm('Import content into production?')
            ) {
                return self::FAILURE;
            }

            $summary = [];

            DB::beginTransaction();

            foreach (ExportContent::TABLES as $table) {
                $inserted = 0;
                $updated = 0;
                $skipped = 0;

                $columns = Schema::getColumnListing($table);

                foreach ($payload['tables'][$table] as $row) {
                    if (
                        ! is_array($row) ||
                        array_diff(array_keys($row), $columns) ||
                        array_diff($columns, array_keys($row))
                    ) {
                        throw new RuntimeException(
                            "Schema mismatch in {$table}"
                        );
                    }

                    if ($table === 'app_tickers') {
                        $row['updated_by'] = null;
                    }

                    $keys = match ($table) {
                        'programme_category' => [
                            'programme_id',
                            'programme_category_id',
                        ],
                        'presenter_programme' => [
                            'presenter_id',
                            'programme_id',
                        ],
                        default => ['id'],
                    };

                    $identity = [];

                    foreach ($keys as $key) {
                        if (! isset($row[$key])) {
                            throw new RuntimeException(
                                "Missing identity in {$table}"
                            );
                        }

                        $identity[$key] = $row[$key];
                    }

                    $existing = DB::table($table)
                        ->where($identity)
                        ->first();

                    if ($existing) {
                        $changes = [];

                        foreach ($row as $column => $value) {
                            $current = $existing->{$column};

                            $same = $value === null || $current === null
                                ? $value === $current
                                : (string) $value === (string) $current;

                            if (! $same) {
                                if (! $allowUpdate) {
                                    throw new RuntimeException(
                                        "Conflict in {$table}: " .
                                        json_encode($identity) .
                                        " ({$column})"
                                    );
                                }

                                $changes[$column] = $value;
                            }
                        }

                        if ($changes !== []) {
                            DB::table($table)
                                ->where($identity)
                                ->update($changes);

                            $this->line(
                                "Updated {$table}: " .
                                json_encode($identity) .
                                " (" . implode(', ', array_keys($changes)) . ")"
                            );

                            $updated++;
                        } else {
                            $skipped++;
                        }

                        continue;
                    }

                    DB::table($table)->insert($row);

                    $inserted++;
                }

                $summary[] = [$table, $inserted, $updated, $skipped];
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }

            $this->table(
                ['Table', 'Inserted', 'Updated', 'Unchanged'],
                $summary
            );

            $this->info($dryRun
                ? 'Dry run successful. Content changes rolled back.'
                : 'Content imported successfully.'
            );

            return self::SUCCESS;

        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
