<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--type=daily}';
    protected $description = 'Backup the database to storage/backups';

    public function handle()
    {
        $type = $this->option('type');
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $filename = "backup_{$type}_{$timestamp}.sqlite";
        
        // Ensure backup directory exists
        $backupPath = storage_path('app/backups');
        if (!file_exists($backupPath)) {
            mkdir($backupPath, 0755, true);
        }

        // Get database path
        $dbPath = database_path('database.sqlite');
        
        if (!file_exists($dbPath)) {
            $this->error('Database file not found!');
            return 1;
        }

        // Copy database file
        $destination = $backupPath . '/' . $filename;
        if (copy($dbPath, $destination)) {
            $fileSize = $this->formatBytes(filesize($destination));
            $this->info("✅ Database backed up successfully!");
            $this->info("📁 File: {$filename}");
            $this->info("💾 Size: {$fileSize}");
            
            // Clean up old backups (keep last 30 daily, 12 weekly)
            $this->cleanupOldBackups($type);
            
            return 0;
        } else {
            $this->error('❌ Backup failed!');
            return 1;
        }
    }

    private function cleanupOldBackups($type)
    {
        $backupPath = storage_path('app/backups');
        $files = glob($backupPath . "/backup_{$type}_*.sqlite");
        
        // Sort by modified time (oldest first)
        usort($files, function($a, $b) {
            return filemtime($a) - filemtime($b);
        });
        
        // Keep last 30 daily backups or 12 weekly backups
        $keepCount = $type === 'daily' ? 30 : 12;
        
        if (count($files) > $keepCount) {
            $filesToDelete = array_slice($files, 0, count($files) - $keepCount);
            foreach ($filesToDelete as $file) {
                unlink($file);
                $this->info("🗑️  Deleted old backup: " . basename($file));
            }
        }
    }

    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
