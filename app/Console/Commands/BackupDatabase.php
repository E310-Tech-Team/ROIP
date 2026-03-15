<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--type=daily}';
    protected $description = 'Backup the database to storage/backups (MySQL via mysqldump, SQLite via file copy)';

    public function handle(): int
    {
        $type      = $this->option('type');
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $backupDir = storage_path('app/backups');

        if (! file_exists($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $driver = DB::connection()->getDriverName();

        return match ($driver) {
            'mysql', 'mariadb' => $this->backupMysql($type, $timestamp, $backupDir),
            'sqlite'           => $this->backupSqlite($type, $timestamp, $backupDir),
            default            => $this->unsupportedDriver($driver),
        };
    }

    // ── MySQL / MariaDB ────────────────────────────────────────────────────────

    private function backupMysql(string $type, string $timestamp, string $backupDir): int
    {
        $config   = config('database.connections.' . config('database.default'));
        $filename = "backup_{$type}_{$timestamp}.sql.gz";
        $dest     = "{$backupDir}/{$filename}";

        $host     = escapeshellarg($config['host'] ?? '127.0.0.1');
        $port     = escapeshellarg($config['port'] ?? '3306');
        $database = escapeshellarg($config['database']);
        $username = escapeshellarg($config['username']);
        $password = $config['password'] ?? '';

        // Build mysqldump command; pipe through gzip for compression
        $passwordFlag = $password !== ''
            ? '-p' . escapeshellarg($password)
            : '';

        $cmd = "mysqldump --single-transaction --routines --triggers "
             . "-h {$host} -P {$port} -u {$username} {$passwordFlag} "
             . "{$database} | gzip > " . escapeshellarg($dest);

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0 || ! file_exists($dest)) {
            $this->error('❌ MySQL backup failed! Check that mysqldump is installed on your server.');
            return 1;
        }

        $this->info('✅ Database backed up successfully!');
        $this->info("📁 File: {$filename}");
        $this->info('💾 Size: ' . $this->formatBytes(filesize($dest)));

        $this->cleanupOldBackups($type, $backupDir, '*.sql.gz');

        return 0;
    }

    // ── SQLite fallback ────────────────────────────────────────────────────────

    private function backupSqlite(string $type, string $timestamp, string $backupDir): int
    {
        $dbPath   = database_path('database.sqlite');
        $filename = "backup_{$type}_{$timestamp}.sqlite";
        $dest     = "{$backupDir}/{$filename}";

        if (! file_exists($dbPath)) {
            $this->error('Database file not found!');
            return 1;
        }

        if (! copy($dbPath, $dest)) {
            $this->error('❌ SQLite backup failed!');
            return 1;
        }

        $this->info('✅ Database backed up successfully!');
        $this->info("📁 File: {$filename}");
        $this->info('💾 Size: ' . $this->formatBytes(filesize($dest)));

        $this->cleanupOldBackups($type, $backupDir, '*.sqlite');

        return 0;
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    private function unsupportedDriver(string $driver): int
    {
        $this->error("❌ Backup not supported for driver: {$driver}");
        return 1;
    }

    private function cleanupOldBackups(string $type, string $backupDir, string $glob): void
    {
        $files = glob("{$backupDir}/backup_{$type}_{$glob}");
        if (! $files) {
            return;
        }

        usort($files, fn ($a, $b) => filemtime($a) - filemtime($b));

        $keepCount      = $type === 'daily' ? 30 : 12;
        $filesToDelete  = array_slice($files, 0, max(0, count($files) - $keepCount));

        foreach ($filesToDelete as $file) {
            unlink($file);
            $this->info('🗑️  Deleted old backup: ' . basename($file));
        }
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow   = (int) floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow   = min($pow, count($units) - 1);
        return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
    }
}
