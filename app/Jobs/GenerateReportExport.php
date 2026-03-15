<?php

namespace App\Jobs;

use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GenerateReportExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(
        public readonly int $userId,
        public readonly string $format,
        public readonly array $filters,
        public readonly string $exportToken,
    ) {}

    public function handle(): void
    {
        if (! in_array($this->format, ['pdf', 'csv'], true)) {
            return;
        }

        $user = User::findOrFail($this->userId);
        $query = $this->buildScopedQuery($user);
        $disk = $this->exportDisk();

        if ($this->format === 'pdf') {
            $this->generatePdf($query, $disk);
            return;
        }

        $this->generateCsv($query, $disk);
    }

    private function generatePdf($query, string $disk): void
    {
        $stats = [
            'total_attendance' => (clone $query)->sum('attendance'),
            'total_souls' => (clone $query)->sum('souls_saved'),
            'total_rededications' => (clone $query)->sum('rededications'),
            'total_sessions' => (clone $query)->count(),
        ];

        $initiativeStats = (clone $query)
            ->join('initiatives', 'initiatives.id', '=', 'outreach_sessions.initiative_id')
            ->select(
                'initiatives.id',
                'initiatives.name',
                DB::raw('COUNT(outreach_sessions.id) as sessions'),
                DB::raw('SUM(outreach_sessions.attendance) as attendance'),
                DB::raw('SUM(outreach_sessions.souls_saved) as souls')
            )
            ->groupBy('initiatives.id', 'initiatives.name')
            ->get();

        $recentSessions = (clone $query)
            ->with(['initiative', 'location.state', 'reportState', 'user.rccgRegion', 'user.rccgProvince'])
            ->latest()
            ->limit(50)
            ->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf', compact('stats', 'initiativeStats', 'recentSessions'));
        Storage::disk($disk)->put("exports/{$this->exportToken}.pdf", $pdf->output());
    }

    private function generateCsv($query, string $disk): void
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'report_export_');
        if ($tempPath === false) {
            throw new RuntimeException('Unable to allocate temporary export file.');
        }

        $file = fopen($tempPath, 'wb');
        if ($file === false) {
            @unlink($tempPath);
            throw new RuntimeException('Unable to open temporary export file for writing.');
        }

        try {
            fputcsv($file, [
                'Date',
                'Initiative',
                'Location',
                'State',
                'User Name',
                'User Email',
                'User Phone',
                'User RCCG Member',
                'User RCCG Region',
                'User RCCG Province',
                'User Account Type',
                'User Denomination',
                'User Organization Name',
                'User Organization Website',
                'User Organization Social',
                'User State Of Residence',
                'User Address',
                'Attendance',
                'Souls Saved',
                'Rededications',
            ]);

            $query->with(['initiative', 'location.state', 'reportState', 'user.rccgRegion', 'user.rccgProvince'])
                ->orderBy('outreach_sessions.id')
                ->chunk(200, function ($sessions) use ($file) {
                    foreach ($sessions as $session) {
                        fputcsv($file, [
                            $session->created_at->format('Y-m-d H:i'),
                            $session->initiative->name ?? 'N/A',
                            $session->location->name ?? 'N/A',
                            $session->reportState?->name ?? $session->location?->state?->name ?? 'N/A',
                            $session->user->name ?? 'N/A',
                            $session->user->email ?? '',
                            $session->user->phone ?? '',
                            (($session->user?->is_rccg_member ?? false) ? 'Yes' : 'No'),
                            $session->user?->rccgRegion?->name ?? '',
                            $session->user?->rccgProvince?->name ?? '',
                            $session->user->account_type ?? '',
                            $session->user->denomination ?? '',
                            $session->user->organization_name ?? '',
                            $session->user->organization_website ?? '',
                            $session->user->organization_social ?? '',
                            $session->user->state_of_residence ?? '',
                            $session->user->address ?? '',
                            $session->attendance,
                            $session->souls_saved,
                            $session->rededications,
                        ]);
                    }
                });
        } finally {
            fclose($file);
        }

        $stream = fopen($tempPath, 'rb');
        if ($stream === false) {
            @unlink($tempPath);
            throw new RuntimeException('Unable to reopen temporary export file for upload.');
        }

        try {
            Storage::disk($disk)->put("exports/{$this->exportToken}.csv", $stream);
        } finally {
            fclose($stream);
            @unlink($tempPath);
        }
    }

    private function buildScopedQuery(User $user)
    {
        $query = OutreachSession::query();

        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            if ($user->state_id) {
                $query->where('report_state_id', $user->state_id);
            } else {
                $query->whereRaw('1=0');
            }
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $query->whereIn('initiative_id', $user->accessibleInitiatives()->pluck('initiatives.id'));
        } elseif ($user->hasRole(Role::LIGHT_BEARER)) {
            $query->where('user_id', $user->id);
        }

        if (! empty($this->filters['start_date'])) {
            $query->whereDate('created_at', '>=', $this->filters['start_date']);
        }

        if (! empty($this->filters['end_date'])) {
            $query->whereDate('created_at', '<=', $this->filters['end_date']);
        }

        if (! empty($this->filters['initiative_id'])) {
            $query->where('initiative_id', (int) $this->filters['initiative_id']);
        }

        if (! empty($this->filters['user_state_of_residence'])) {
            $query->whereHas('user', function ($userQuery) {
                $userQuery->where('state_of_residence', (string) $this->filters['user_state_of_residence']);
            });
        }

        if (! empty($this->filters['account_type'])) {
            $query->whereHas('user', function ($userQuery) {
                $userQuery->where('account_type', (string) $this->filters['account_type']);
            });
        }

        if (! empty($this->filters['denomination'])) {
            $query->whereHas('user', function ($userQuery) {
                $userQuery->where('denomination', (string) $this->filters['denomination']);
            });
        }

        if (array_key_exists('is_rccg_member', $this->filters) && $this->filters['is_rccg_member'] !== '') {
            $isRccgMember = filter_var($this->filters['is_rccg_member'], FILTER_VALIDATE_BOOLEAN);
            $query->whereHas('user', function ($userQuery) use ($isRccgMember) {
                $userQuery->where('is_rccg_member', $isRccgMember);
            });
        }

        if (! empty($this->filters['rccg_region_id'])) {
            $query->whereHas('user', function ($userQuery) {
                $userQuery->where('rccg_region_id', (int) $this->filters['rccg_region_id']);
            });
        }

        if (! empty($this->filters['rccg_province_id'])) {
            $query->whereHas('user', function ($userQuery) {
                $userQuery->where('rccg_province_id', (int) $this->filters['rccg_province_id']);
            });
        }

        return $query;
    }

    private function exportDisk(): string
    {
        $disk = (string) config('filesystems.export_disk', env('EXPORT_DISK', 'local'));

        return is_array(config("filesystems.disks.{$disk}")) ? $disk : 'local';
    }
}
