<?php

namespace App\Http\Controllers;

use App\Models\OutreachSession;
use App\Models\User;
use App\Models\Initiative;
use App\Models\Location;
use App\Models\State;
use App\Support\MysqlClientCredentials;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Carbon\Carbon;
use ZipArchive;

class DataManagementController extends Controller
{
    public function index()
    {
        $this->authorize('manage-data');
        
        // Get backup files
        $backups = $this->getBackupFiles();
        
        // Get statistics
        $stats = [
            'total_outreaches' => OutreachSession::count(),
            'total_users' => User::count(),
            'total_initiatives' => Initiative::count(),
            'total_locations' => Location::count(),
            'database_size' => $this->getDatabaseSize(),
        ];
        
        return view('data-management.index', compact('backups', 'stats'));
    }

    public function exportAll(Request $request)
    {
        $this->authorize('manage-data');


        $format = $request->input('format', 'csv'); // csv or sql
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        
        if ($format === 'csv') {
            return $this->exportAllCSV($timestamp);
        } else {
            return $this->exportDatabase($timestamp);
        }
    }

    private function exportAllCSV($timestamp)
    {
        $exportsDir = storage_path('app/exports');
        if (!file_exists($exportsDir)) {
            mkdir($exportsDir, 0755, true);
        }

        $zipPath = "{$exportsDir}/export_all_{$timestamp}.zip";

        // Each per-table CSV is streamed to its own tempfile so we never
        // hold an entire table in PHP memory. The tempfiles are added to
        // the ZIP via addFile() and cleaned up after close().
        $tempFiles = [];

        try {
            $tempFiles['outreach_sessions.csv'] = $this->streamOutreachSessionsCsv();
            $tempFiles['users.csv'] = $this->streamUsersCsv();
            $tempFiles['initiatives.csv'] = $this->streamInitiativesCsv();
            $tempFiles['locations.csv'] = $this->streamLocationsCsv();
            $tempFiles['states.csv'] = $this->streamStatesCsv();

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
                return back()->with('error', 'Could not create export file');
            }

            foreach ($tempFiles as $name => $path) {
                $zip->addFile($path, $name);
            }
            $zip->addFromString('README.txt', $this->generateReadme());

            $zip->close();
        } catch (\Throwable $e) {
            foreach ($tempFiles as $path) {
                if (is_string($path) && is_file($path)) {
                    @unlink($path);
                }
            }
            throw $e;
        }

        // Per-table tempfiles were copied into the ZIP; clean them up. Laravel
        // will delete the ZIP itself after streaming because of deleteFileAfterSend().
        foreach ($tempFiles as $path) {
            if (is_string($path) && is_file($path)) {
                @unlink($path);
            }
        }

        return Response::download($zipPath, "light_bearers_hub_export_{$timestamp}.zip")
            ->deleteFileAfterSend(true);
    }

    private function streamOutreachSessionsCsv(): string
    {
        return $this->writeCsv(function ($file) {
            fputcsv($file, [
                'ID', 'User Name', 'User Email', 'User Phone', 'User RCCG Member',
                'User RCCG Region', 'User RCCG Province', 'User Account Type',
                'User Denomination', 'User Organization Name', 'User Organization Website',
                'User Organization Social', 'User State Of Residence', 'User Address',
                'Initiative', 'Location', 'State', 'Souls Saved', 'Attendance',
                'Rededications', 'Date', 'Notes', 'Created At',
            ]);

            OutreachSession::with([
                'user.rccgRegion', 'user.rccgProvince',
                'initiative', 'location.state', 'reportState',
            ])
                ->orderBy('id')
                ->chunk(200, function ($sessions) use ($file) {
                    foreach ($sessions as $session) {
                        fputcsv($file, [
                            $session->id,
                            $session->user->name ?? '',
                            $session->user->email ?? '',
                            $session->user->phone ?? '',
                            ($session->user?->is_rccg_member ?? false) ? 'Yes' : 'No',
                            $session->user?->rccgRegion?->name ?? '',
                            $session->user?->rccgProvince?->name ?? '',
                            $session->user->account_type ?? '',
                            $session->user->denomination ?? '',
                            $session->user->organization_name ?? '',
                            $session->user->organization_website ?? '',
                            $session->user->organization_social ?? '',
                            $session->user->state_of_residence ?? '',
                            $session->user->address ?? '',
                            $session->initiative->name ?? '',
                            $session->location->name ?? '',
                            $session->reportState?->name ?? $session->location?->state?->name ?? '',
                            $session->souls_saved ?? 0,
                            $session->attendance ?? 0,
                            $session->rededications ?? 0,
                            optional($session->created_at)->format('Y-m-d') ?? '',
                            $session->notes ?? '',
                            optional($session->created_at)->toDateTimeString() ?? '',
                        ]);
                    }
                });
        });
    }

    private function streamUsersCsv(): string
    {
        return $this->writeCsv(function ($file) {
            fputcsv($file, [
                'ID', 'Name', 'Email', 'Phone', 'Account Type', 'RCCG Member',
                'RCCG Region', 'RCCG Province', 'Denomination', 'Organization Name',
                'Organization Website', 'Organization Social', 'State Of Residence',
                'Address', 'Role', 'Coordinator State', 'Email Verified', 'Created At',
            ]);

            User::with(['role', 'state', 'rccgRegion', 'rccgProvince'])
                ->orderBy('id')
                ->chunk(200, function ($users) use ($file) {
                    foreach ($users as $user) {
                        fputcsv($file, [
                            $user->id,
                            $user->name,
                            $user->email,
                            $user->phone ?? '',
                            $user->account_type ?? '',
                            ($user->is_rccg_member ?? false) ? 'Yes' : 'No',
                            $user->rccgRegion?->name ?? '',
                            $user->rccgProvince?->name ?? '',
                            $user->denomination ?? '',
                            $user->organization_name ?? '',
                            $user->organization_website ?? '',
                            $user->organization_social ?? '',
                            $user->state_of_residence ?? '',
                            $user->address ?? '',
                            $user->role->name ?? 'N/A',
                            $user->state->name ?? 'N/A',
                            $user->email_verified_at ? 'Yes' : 'No',
                            optional($user->created_at)->toDateTimeString() ?? '',
                        ]);
                    }
                });
        });
    }

    private function streamInitiativesCsv(): string
    {
        return $this->writeCsv(function ($file) {
            fputcsv($file, ['ID', 'Name', 'Description', 'Active', 'Created At']);

            Initiative::query()->orderBy('id')->chunk(200, function ($initiatives) use ($file) {
                foreach ($initiatives as $initiative) {
                    fputcsv($file, [
                        $initiative->id,
                        $initiative->name,
                        $initiative->description ?? '',
                        $initiative->is_active ? 'Yes' : 'No',
                        optional($initiative->created_at)->toDateTimeString() ?? '',
                    ]);
                }
            });
        });
    }

    private function streamLocationsCsv(): string
    {
        return $this->writeCsv(function ($file) {
            fputcsv($file, ['ID', 'Name', 'State', 'Address', 'Type', 'Created At']);

            Location::with('state')->orderBy('id')->chunk(200, function ($locations) use ($file) {
                foreach ($locations as $location) {
                    fputcsv($file, [
                        $location->id,
                        $location->name,
                        $location->state->name ?? '',
                        $location->address ?? '',
                        $location->type ?? '',
                        optional($location->created_at)->toDateTimeString() ?? '',
                    ]);
                }
            });
        });
    }

    private function streamStatesCsv(): string
    {
        return $this->writeCsv(function ($file) {
            fputcsv($file, ['ID', 'Name', 'Code', 'Created At']);

            State::query()->orderBy('id')->chunk(200, function ($states) use ($file) {
                foreach ($states as $state) {
                    fputcsv($file, [
                        $state->id,
                        $state->name,
                        $state->code ?? '',
                        optional($state->created_at)->toDateTimeString() ?? '',
                    ]);
                }
            });
        });
    }

    /**
     * Write CSV rows to a temp file via the supplied callback and return its path.
     */
    private function writeCsv(\Closure $writer): string
    {
        $path = tempnam(sys_get_temp_dir(), 'roip_export_');
        if ($path === false) {
            throw new \RuntimeException('Unable to allocate temporary CSV export file.');
        }

        $file = fopen($path, 'wb');
        if ($file === false) {
            @unlink($path);
            throw new \RuntimeException('Unable to open temporary CSV export file for writing.');
        }

        try {
            $writer($file);
        } finally {
            fclose($file);
        }

        return $path;
    }

    private function exportDatabase($timestamp)
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $dbPath   = database_path('database.sqlite');
            $filename = "database_export_{$timestamp}.sqlite";
            return Response::download($dbPath, $filename);
        }

        // MySQL/MariaDB: trigger a mysqldump and stream the result
        $config   = config('database.connections.' . config('database.default'));
        $filename = "database_export_{$timestamp}.sql.gz";
        $tmpFile  = storage_path("app/exports/{$filename}");

        if (! file_exists(dirname($tmpFile))) {
            mkdir(dirname($tmpFile), 0755, true);
        }

        $credentials = MysqlClientCredentials::fromConfig($config);

        try {
            $cmd = 'mysqldump '.$credentials->flag()
                 . ' --single-transaction '
                 . escapeshellarg($config['database'])
                 . ' | gzip > '.escapeshellarg($tmpFile);

            exec($cmd, $output, $exitCode);
        } finally {
            $credentials->delete();
        }

        if ($exitCode !== 0 || ! file_exists($tmpFile)) {
            return back()->with('error', 'Database export failed. Ensure mysqldump is installed.');
        }

        return Response::download($tmpFile, $filename)->deleteFileAfterSend(true);
    }

    public function downloadBackup($filename)
    {
        $this->authorize('manage-data');


        $path = storage_path('app/backups/' . $filename);
        
        if (!file_exists($path)) {
            return back()->with('error', 'Backup file not found');
        }
        
        return Response::download($path);
    }

    public function manualBackup()
    {
        $this->authorize('manage-data');

        // Backups can take minutes on a real dataset. Dispatch to the queue so
        // the request returns immediately and the operator isn't holding open
        // a PHP-FPM worker. The scheduled command path is unchanged.
        \App\Jobs\RunDatabaseBackup::dispatch('manual');

        return back()->with('success', 'Manual backup started. It will appear in the backups list once complete.');
    }

    private function getBackupFiles()
    {
        $backupPath = storage_path('app/backups');

        if (! file_exists($backupPath)) {
            return collect();
        }

        // Collect both MySQL (.sql.gz) and legacy SQLite backups
        $files = array_merge(
            glob($backupPath . '/*.sql.gz') ?: [],
            glob($backupPath . '/*.sqlite') ?: [],
        );

        return collect($files)->map(function ($file) {
            $base = basename($file);
            return [
                'name' => $base,
                'size' => $this->formatBytes(filesize($file)),
                'date' => Carbon::createFromTimestamp(filemtime($file)),
                'type' => str_contains($base, 'daily') ? 'Daily'
                    : (str_contains($base, 'weekly') ? 'Weekly' : 'Manual'),
            ];
        })->sortByDesc('date')->values();
    }

    private function getDatabaseSize(): string
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $dbPath = database_path('database.sqlite');
            return file_exists($dbPath) ? $this->formatBytes(filesize($dbPath)) : '0 B';
        }

        // MySQL: query information_schema for the live database size
        $config   = config('database.connections.' . config('database.default'));
        $database = $config['database'] ?? null;

        if (! $database) {
            return 'Unknown';
        }

        $row = DB::selectOne(
            "SELECT ROUND(SUM(data_length + index_length), 0) AS size
               FROM information_schema.tables
              WHERE table_schema = ?",
            [$database]
        );

        return $row && $row->size ? $this->formatBytes((int) $row->size) : '0 B';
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

    private function generateReadme()
    {
        return "Light Bearers Hub - Data Export\n" .
               "================================\n\n" .
               "Export Date: " . Carbon::now()->toDateTimeString() . "\n\n" .
               "This archive contains the following CSV files:\n" .
               "- outreach_sessions.csv: All outreach session data\n" .
               "- users.csv: All user accounts\n" .
               "- initiatives.csv: All initiatives/programs\n" .
               "- locations.csv: All outreach locations\n" .
               "- states.csv: All states\n\n" .
               "These files can be used for:\n" .
               "- Archival purposes\n" .
               "- Data analysis in Excel/Google Sheets\n" .
               "- Migration to another system\n" .
               "- Backup and disaster recovery\n\n" .
               "For questions, contact your system administrator.\n";
    }
}
