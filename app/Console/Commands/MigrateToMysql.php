<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MigrateToMysql extends Command
{
    protected $signature = 'db:migrate-to-mysql
        {--source=database/database.sqlite : Relative or absolute path to the SQLite file}
        {--chunk=500 : Number of records per batch insert}
        {--truncate : Truncate target tables before import}
        {--dry-run : Show migration plan without writing data}
        {--force : Run without interactive confirmation}';

    protected $description = 'Safely migrate data from SQLite into the configured MySQL/MariaDB database';

    /** @var list<string> */
    private array $skipTables = [
        'migrations',
        'jobs',
        'job_batches',
        'failed_jobs',
        'cache',
        'cache_locks',
    ];

    /** @var list<string> */
    private array $preferredOrder = [
        'roles',
        'permissions',
        'states',
        'state_aliases',
        'rccg_regions',
        'rccg_provinces',
        'partners',
        'users',
        'initiatives',
        'locations',
        'initiative_user',
        'outreach_sessions',
        'saved_filters',
        'notifications',
        'audit_logs',
        'email_verification_codes',
        'personal_access_tokens',
        'password_reset_tokens',
        'sessions',
    ];

    private string $sourceConnection = 'sqlite_migration_source';
    private string $targetConnection;

    public function handle(): int
    {
        $this->targetConnection = (string) config('database.default');
        $targetDriver = DB::connection($this->targetConnection)->getDriverName();

        if (! in_array($targetDriver, ['mysql', 'mariadb'], true)) {
            $this->error("The default database connection must be MySQL/MariaDB. Current driver: {$targetDriver}");
            return self::FAILURE;
        }

        $sourcePath = $this->resolveSourcePath();
        if (! is_file($sourcePath)) {
            $this->error("SQLite source file not found: {$sourcePath}");
            return self::FAILURE;
        }

        $chunkSize = max(1, (int) $this->option('chunk'));
        $truncate = (bool) $this->option('truncate');
        $dryRun = (bool) $this->option('dry-run');

        if (app()->environment('production') && ! (bool) $this->option('force')) {
            $this->error('Production mode detected. Re-run with --force after reviewing dry-run output.');
            return self::FAILURE;
        }

        if (! $dryRun && ! (bool) $this->option('force')) {
            if (! $this->confirm('This will copy data into the current MySQL database. Continue?')) {
                $this->warn('Migration cancelled.');
                return self::SUCCESS;
            }
        }

        try {
            $this->configureSourceConnection($sourcePath);
            [$tables, $skippedTables] = $this->resolveMigratableTables();

            if ($tables === []) {
                $this->warn('No shared tables found between source SQLite and target MySQL schema.');
                return self::SUCCESS;
            }

            if ($skippedTables !== []) {
                $this->line('Skipped tables: '.implode(', ', $skippedTables));
            }

            $plan = $this->buildPlan($tables);
            $this->table(['Table', 'SQLite Rows', 'MySQL Rows'], array_map(fn ($row) => [
                $row['table'],
                $row['source_count'],
                $row['target_count'],
            ], $plan));

            if ($dryRun) {
                $this->info('Dry run complete. No data was written.');
                return self::SUCCESS;
            }

            if (! $truncate) {
                $nonEmpty = array_values(array_filter($plan, fn ($row) => $row['target_count'] > 0));
                if ($nonEmpty !== []) {
                    $this->error('Target database is not empty for one or more tables. Use --truncate to replace existing rows.');
                    foreach ($nonEmpty as $row) {
                        $this->line("- {$row['table']}: {$row['target_count']} existing rows");
                    }
                    return self::FAILURE;
                }
            }

            $this->setForeignKeyChecks(false);

            foreach ($tables as $table) {
                if ($truncate) {
                    DB::connection($this->targetConnection)->table($table)->truncate();
                }

                $inserted = $this->copyTable($table, $chunkSize);
                $this->info("Migrated {$inserted} row(s) into {$table}.");
            }

            $this->info('SQLite to MySQL migration completed successfully.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Migration failed: '.$e->getMessage());
            return self::FAILURE;
        } finally {
            $this->setForeignKeyChecks(true);
            DB::purge($this->sourceConnection);
        }
    }

    private function resolveSourcePath(): string
    {
        $source = (string) $this->option('source');

        if ($source === '') {
            $source = 'database/database.sqlite';
        }

        return str_starts_with($source, '/') ? $source : base_path($source);
    }

    private function configureSourceConnection(string $sqlitePath): void
    {
        $sqliteConfig = config('database.connections.sqlite');
        if (! is_array($sqliteConfig)) {
            throw new \RuntimeException('Base sqlite connection config is missing.');
        }

        $sqliteConfig['database'] = $sqlitePath;

        config([
            "database.connections.{$this->sourceConnection}" => $sqliteConfig,
        ]);

        DB::purge($this->sourceConnection);
        DB::connection($this->sourceConnection)->getPdo();
    }

    /**
     * @return array{0:list<string>,1:list<string>}
     */
    private function resolveMigratableTables(): array
    {
        $sourceTables = Schema::connection($this->sourceConnection)->getTableListing();
        $targetTables = Schema::connection($this->targetConnection)->getTableListing();

        $common = array_values(array_intersect($sourceTables, $targetTables));

        $tables = array_values(array_filter(
            $common,
            fn ($table) => ! in_array($table, $this->skipTables, true)
        ));

        $skipped = array_values(array_diff($common, $tables));

        return [$this->sortByPreferredOrder($tables), $skipped];
    }

    /**
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function sortByPreferredOrder(array $tables): array
    {
        $priority = array_flip($this->preferredOrder);

        usort($tables, function (string $a, string $b) use ($priority): int {
            $aRank = $priority[$a] ?? PHP_INT_MAX;
            $bRank = $priority[$b] ?? PHP_INT_MAX;

            if ($aRank === $bRank) {
                return strcmp($a, $b);
            }

            return $aRank <=> $bRank;
        });

        return $tables;
    }

    /**
     * @param  list<string>  $tables
     * @return list<array{table:string,source_count:int,target_count:int}>
     */
    private function buildPlan(array $tables): array
    {
        $plan = [];

        foreach ($tables as $table) {
            $plan[] = [
                'table' => $table,
                'source_count' => (int) DB::connection($this->sourceConnection)->table($table)->count(),
                'target_count' => (int) DB::connection($this->targetConnection)->table($table)->count(),
            ];
        }

        return $plan;
    }

    private function copyTable(string $table, int $chunkSize): int
    {
        $targetColumns = Schema::connection($this->targetConnection)->getColumnListing($table);
        $sourceColumns = Schema::connection($this->sourceConnection)->getColumnListing($table);

        $columns = array_values(array_intersect($targetColumns, $sourceColumns));
        if ($columns === []) {
            return 0;
        }

        $query = DB::connection($this->sourceConnection)->table($table)->select($columns);

        if (in_array('id', $columns, true)) {
            $query->orderBy('id');
        } elseif (in_array('created_at', $columns, true)) {
            $query->orderBy('created_at');
        }

        $buffer = [];
        $inserted = 0;

        foreach ($query->cursor() as $row) {
            $record = [];

            foreach ($columns as $column) {
                $record[$column] = $row->{$column} ?? null;
            }

            $buffer[] = $record;

            if (count($buffer) >= $chunkSize) {
                DB::connection($this->targetConnection)->table($table)->insert($buffer);
                $inserted += count($buffer);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            DB::connection($this->targetConnection)->table($table)->insert($buffer);
            $inserted += count($buffer);
        }

        return $inserted;
    }

    private function setForeignKeyChecks(bool $enabled): void
    {
        $driver = DB::connection($this->targetConnection)->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::connection($this->targetConnection)->statement('SET FOREIGN_KEY_CHECKS='.($enabled ? '1' : '0'));
    }
}
