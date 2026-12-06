<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class GenerateSchemaDoc extends Command
{
    protected $signature = 'schema:sync {--path=config/SCHEMA.md}';

    protected $description = 'Regenerate SCHEMA.md directly from the current database tables, columns, and foreign keys';

    private const array EXCLUDED_TABLES = [
        'migrations',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'sessions',
        'password_reset_tokens',
        'personal_access_tokens',
    ];

    public function handle(): int
    {
        $tables = collect(Schema::getTableListing())
            ->map(fn ($t) => is_array($t) ? ($t['name'] ?? '') : (string) $t)
            ->filter(fn (string $name) => $name !== '' && ! in_array($name, self::EXCLUDED_TABLES, true))
            ->sort()
            ->values();

        $lines = [
            '# Campaign Hub Database Schema',
            '',
            'Auto-generated from live database metadata on ' . now()->toDateTimeString() . '.',
            '',
        ];

        foreach ($tables as $table) {
            $columns = collect(Schema::getColumns($table))
                ->map(function (array $col): string {
                    $name = $col['name'];
                    $type = $col['type_name'] ?? $col['type'] ?? 'mixed';
                    $nullable = ! empty($col['nullable']) ? 'nullable' : 'required';

                    return "`{$name}` ({$type}, {$nullable})";
                })
                ->implode(', ');

            $fks = collect(Schema::getForeignKeys($table))
                ->map(function (array $fk): string {
                    $cols = implode(', ', $fk['columns'] ?? []);
                    $refTable = $fk['foreign_table'] ?? '';
                    $refCols = implode(', ', $fk['foreign_columns'] ?? []);

                    return "`{$cols}` -> `{$refTable}.{$refCols}`";
                })
                ->implode('; ');

            $lines[] = "## `{$table}`";
            $lines[] = "- **Columns:** {$columns}";
            if ($fks !== '') {
                $lines[] = "- **Foreign Keys:** {$fks}";
            }
            $lines[] = '';
        }

        $targetPath = base_path((string) $this->option('path'));
        File::ensureDirectoryExists(dirname($targetPath));
        File::put($targetPath, implode(PHP_EOL, $lines));

        $this->info("Updated schema documentation at {$targetPath} ({$tables->count()} tables).");

        return self::SUCCESS;
    }
}
