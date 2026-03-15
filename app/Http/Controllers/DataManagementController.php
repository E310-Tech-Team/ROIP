<?php

namespace App\Http\Controllers;

use App\Models\OutreachSession;
use App\Models\User;
use App\Models\Initiative;
use App\Models\Location;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Carbon\Carbon;
use ZipArchive;

class DataManagementController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', User::class); // Only admins
        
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
        $this->authorize('viewAny', User::class);
        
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
        $zipPath = storage_path("app/exports/export_all_{$timestamp}.zip");
        
        // Ensure export directory exists
        if (!file_exists(storage_path('app/exports'))) {
            mkdir(storage_path('app/exports'), 0755, true);
        }
        
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) {
            return back()->with('error', 'Could not create export file');
        }
        
        // Export each table
        $this->addCSVToZip($zip, 'outreach_sessions.csv', $this->exportOutreachSessionsCSV());
        $this->addCSVToZip($zip, 'users.csv', $this->exportUsersCSV());
        $this->addCSVToZip($zip, 'initiatives.csv', $this->exportInitiativesCSV());
        $this->addCSVToZip($zip, 'locations.csv', $this->exportLocationsCSV());
        $this->addCSVToZip($zip, 'states.csv', $this->exportStatesCSV());
        
        // Add README
        $readme = $this->generateReadme();
        $zip->addFromString('README.txt', $readme);
        
        $zip->close();
        
        return Response::download($zipPath, "light_bearers_hub_export_{$timestamp}.zip")->deleteFileAfterSend(true);
    }

    private function exportOutreachSessionsCSV()
    {
        $sessions = OutreachSession::with([
            'user.rccgRegion',
            'user.rccgProvince',
            'initiative',
            'location.state',
            'reportState',
        ])->get();
        
        $csv = "ID,User Name,User Email,User Phone,User RCCG Member,User RCCG Region,User RCCG Province,User Account Type,User Denomination,User Organization Name,User Organization Website,User Organization Social,User State Of Residence,User Address,Initiative,Location,State,Souls Saved,Attendance,Rededications,Date,Notes,Created At\n";
        
        foreach ($sessions as $session) {
            $csv .= implode(',', [
                $session->id,
                '"' . str_replace('"', '""', $session->user->name ?? '') . '"',
                '"' . ($session->user->email ?? '') . '"',
                '"' . ($session->user->phone ?? '') . '"',
                '"' . ((($session->user?->is_rccg_member ?? false) ? 'Yes' : 'No')) . '"',
                '"' . str_replace('"', '""', $session->user?->rccgRegion?->name ?? '') . '"',
                '"' . str_replace('"', '""', $session->user?->rccgProvince?->name ?? '') . '"',
                '"' . str_replace('"', '""', $session->user->account_type ?? '') . '"',
                '"' . str_replace('"', '""', $session->user->denomination ?? '') . '"',
                '"' . str_replace('"', '""', $session->user->organization_name ?? '') . '"',
                '"' . str_replace('"', '""', $session->user->organization_website ?? '') . '"',
                '"' . str_replace('"', '""', $session->user->organization_social ?? '') . '"',
                '"' . str_replace('"', '""', $session->user->state_of_residence ?? '') . '"',
                '"' . str_replace('"', '""', $session->user->address ?? '') . '"',
                '"' . str_replace('"', '""', $session->initiative->name ?? '') . '"',
                '"' . str_replace('"', '""', $session->location->name ?? '') . '"',
                '"' . str_replace('"', '""', $session->reportState?->name ?? $session->location?->state?->name ?? '') . '"',
                $session->souls_saved ?? 0,
                $session->attendance ?? 0,
                $session->rededications ?? 0,
                '"' . $session->created_at->format('Y-m-d') . '"',
                '"' . str_replace('"', '""', $session->notes ?? '') . '"',
                '"' . $session->created_at->toDateTimeString() . '"'
            ]) . "\n";
        }
        
        return $csv;
    }

    private function exportUsersCSV()
    {
        $users = User::with(['role', 'state', 'rccgRegion', 'rccgProvince'])->get();
        
        $csv = "ID,Name,Email,Phone,Account Type,RCCG Member,RCCG Region,RCCG Province,Denomination,Organization Name,Organization Website,Organization Social,State Of Residence,Address,Role,Coordinator State,Email Verified,Created At\n";
        
        foreach ($users as $user) {
            $csv .= implode(',', [
                $user->id,
                '"' . str_replace('"', '""', $user->name) . '"',
                '"' . $user->email . '"',
                '"' . ($user->phone ?? '') . '"',
                '"' . ($user->account_type ?? '') . '"',
                '"' . (($user->is_rccg_member ?? false) ? 'Yes' : 'No') . '"',
                '"' . str_replace('"', '""', $user->rccgRegion?->name ?? '') . '"',
                '"' . str_replace('"', '""', $user->rccgProvince?->name ?? '') . '"',
                '"' . str_replace('"', '""', $user->denomination ?? '') . '"',
                '"' . str_replace('"', '""', $user->organization_name ?? '') . '"',
                '"' . str_replace('"', '""', $user->organization_website ?? '') . '"',
                '"' . str_replace('"', '""', $user->organization_social ?? '') . '"',
                '"' . str_replace('"', '""', $user->state_of_residence ?? '') . '"',
                '"' . str_replace('"', '""', $user->address ?? '') . '"',
                '"' . ($user->role->name ?? 'N/A') . '"',
                '"' . ($user->state->name ?? 'N/A') . '"',
                $user->email_verified_at ? 'Yes' : 'No',
                '"' . $user->created_at->toDateTimeString() . '"'
            ]) . "\n";
        }
        
        return $csv;
    }

    private function exportInitiativesCSV()
    {
        $initiatives = Initiative::all();
        
        $csv = "ID,Name,Description,Active,Created At\n";
        
        foreach ($initiatives as $initiative) {
            $csv .= implode(',', [
                $initiative->id,
                '"' . str_replace('"', '""', $initiative->name) . '"',
                '"' . str_replace('"', '""', $initiative->description ?? '') . '"',
                $initiative->is_active ? 'Yes' : 'No',
                '"' . $initiative->created_at->toDateTimeString() . '"'
            ]) . "\n";
        }
        
        return $csv;
    }

    private function exportLocationsCSV()
    {
        $locations = Location::with('state')->get();
        
        $csv = "ID,Name,State,Address,Type,Created At\n";
        
        foreach ($locations as $location) {
            $csv .= implode(',', [
                $location->id,
                '"' . str_replace('"', '""', $location->name) . '"',
                '"' . ($location->state->name ?? '') . '"',
                '"' . str_replace('"', '""', $location->address ?? '') . '"',
                '"' . ($location->type ?? '') . '"',
                '"' . $location->created_at->toDateTimeString() . '"'
            ]) . "\n";
        }
        
        return $csv;
    }

    private function exportStatesCSV()
    {
        $states = State::all();
        
        $csv = "ID,Name,Code,Created At\n";
        
        foreach ($states as $state) {
            $csv .= implode(',', [
                $state->id,
                '"' . str_replace('"', '""', $state->name) . '"',
                '"' . ($state->code ?? '') . '"',
                '"' . $state->created_at->toDateTimeString() . '"'
            ]) . "\n";
        }
        
        return $csv;
    }

    private function addCSVToZip($zip, $filename, $content)
    {
        $zip->addFromString($filename, $content);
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

        $host     = escapeshellarg($config['host'] ?? '127.0.0.1');
        $port     = escapeshellarg($config['port'] ?? '3306');
        $database = escapeshellarg($config['database']);
        $username = escapeshellarg($config['username']);
        $password = $config['password'] ?? '';
        $pwFlag   = $password !== '' ? '-p' . escapeshellarg($password) : '';

        $cmd = "mysqldump --single-transaction -h {$host} -P {$port} -u {$username} {$pwFlag} {$database} | gzip > " . escapeshellarg($tmpFile);
        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0 || ! file_exists($tmpFile)) {
            return back()->with('error', 'Database export failed. Ensure mysqldump is installed.');
        }

        return Response::download($tmpFile, $filename)->deleteFileAfterSend(true);
    }

    public function downloadBackup($filename)
    {
        $this->authorize('viewAny', User::class);
        
        $path = storage_path('app/backups/' . $filename);
        
        if (!file_exists($path)) {
            return back()->with('error', 'Backup file not found');
        }
        
        return Response::download($path);
    }

    public function manualBackup()
    {
        $this->authorize('viewAny', User::class);
        
        \Artisan::call('backup:database', ['--type' => 'manual']);
        
        return back()->with('success', 'Manual backup created successfully!');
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
