<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateReportExport;
use App\Models\Initiative;
use App\Models\OutreachSession;
use App\Models\RccgProvince;
use App\Models\RccgRegion;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('view-reports');

        $user = Auth::user();
        $query = $this->buildQuery($request, $user);
        $filterOptions = $this->buildFilterOptions($request, $user);

        $stats = [
            'total_attendance' => (clone $query)->sum('attendance'),
            'total_souls' => (clone $query)->sum('souls_saved'),
            'total_rededications' => (clone $query)->sum('rededications'),
            'total_sessions' => (clone $query)->count(),
        ];

        $trendData = $this->buildMonthlyTrend(clone $query);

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

        return view('reports.index', compact('stats', 'trendData', 'initiativeStats', 'filterOptions'));
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('view-reports');

        return $this->queueExport($request, 'pdf');
    }

    public function exportCsv(Request $request)
    {
        $this->authorize('view-reports');

        return $this->queueExport($request, 'csv');
    }

    public function downloadExport(Request $request, string $token, string $format)
    {
        if (!in_array($format, ['pdf', 'csv'], true) || !Str::isUuid($token)) {
            abort(404);
        }

        $disk = $this->exportDisk();
        $path = "exports/{$token}.{$format}";

        if (!Storage::disk($disk)->exists($path)) {
            $payload = [
                'status' => 'processing',
                'message' => 'Export is still being generated. Retry shortly.',
                'download_url' => route('reports.export.download', ['token' => $token, 'format' => $format]),
            ];

            return $request->expectsJson()
                ? response()->json($payload, 202)
                : response($payload['message'], 202);
        }

        return Storage::disk($disk)->download($path, "reach4christ-report-{$token}.{$format}");
    }

    public function showInitiative(Request $request, int $id)
    {
        $this->authorize('view-reports');

        $initiative = Initiative::findOrFail($id);
        $user = Auth::user();

        if (!$this->canViewInitiative($user, $initiative)) {
            abort(403, 'Unauthorized access to this initiative report.');
        }

        $query = $this->buildQuery($request, $user);
        $query->where('initiative_id', $initiative->id);

        $stats = [
            'total_attendance' => (clone $query)->sum('attendance'),
            'total_souls' => (clone $query)->sum('souls_saved'),
            'total_rededications' => (clone $query)->sum('rededications'),
            'total_sessions' => (clone $query)->count(),
        ];

        $trendData = $this->buildMonthlyTrend(clone $query);

        $stateStats = (clone $query)
            ->join('states', 'states.id', '=', 'outreach_sessions.report_state_id')
            ->select(
                'states.name',
                DB::raw('SUM(outreach_sessions.attendance) as attendance'),
                DB::raw('SUM(outreach_sessions.souls_saved) as souls')
            )
            ->groupBy('states.name')
            ->orderByDesc('attendance')
            ->limit(10)
            ->get();

        $recentSessions = (clone $query)->with('location.state', 'reportState', 'user')->latest()->limit(50)->get();

        $filterOptions = $this->buildFilterOptions($request, $user, $initiative->id);

        return view('reports.initiative', compact('initiative', 'stats', 'trendData', 'stateStats', 'recentSessions', 'filterOptions'));
    }

    private function canViewInitiative($user, $initiative)
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        if ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            return $user->accessibleInitiatives()
                ->where('initiatives.id', $initiative->id)
                ->exists();
        }

        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            // State coordinators can see any initiative report; rows are still
            // scoped to their state via buildQuery() before aggregates run.
            return $user->state_id !== null;
        }

        if ($user->hasRole(Role::PARTNER_ADMIN)) {
            return $user->partner_id !== null;
        }

        if ($user->hasRole(Role::LIGHT_BEARER)) {
            // A Light Bearer can view any initiative they have ever reported on.
            return $user->outreachSessions()
                ->where('initiative_id', $initiative->id)
                ->exists();
        }

        return false;
    }

    private function buildQuery(Request $request, $user, bool $applyRegistrationFilters = true)
    {
        $query = OutreachSession::query();

        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            if ($user->state_id) {
                $query->where('report_state_id', $user->state_id);
            } else {
                $query->whereRaw('1=0');
            }
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $initiativeIds = $user->accessibleInitiatives->pluck('id');
            $query->whereIn('initiative_id', $initiativeIds);
        } elseif ($user->hasRole(Role::LIGHT_BEARER)) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('initiative_id')) {
            $query->where('initiative_id', $request->initiative_id);
        }

        if ($applyRegistrationFilters) {
            if ($request->filled('user_state_of_residence')) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('state_of_residence', $request->string('user_state_of_residence')->toString());
                });
            }

            if ($request->filled('account_type')) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('account_type', $request->string('account_type')->toString());
                });
            }

            if ($request->filled('denomination')) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('denomination', $request->string('denomination')->toString());
                });
            }

            if ($request->has('is_rccg_member') && $request->input('is_rccg_member') !== '') {
                $isRccgMember = filter_var($request->input('is_rccg_member'), FILTER_VALIDATE_BOOLEAN);

                $query->whereHas('user', function ($q) use ($isRccgMember) {
                    $q->where('is_rccg_member', $isRccgMember);
                });
            }

            if ($request->filled('rccg_region_id')) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('rccg_region_id', $request->integer('rccg_region_id'));
                });
            }

            if ($request->filled('rccg_province_id')) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('rccg_province_id', $request->integer('rccg_province_id'));
                });
            }
        }

        return $query;
    }

    private function buildFilterOptions(Request $request, $user, ?int $initiativeId = null): array
    {
        $baseQuery = $this->buildQuery($request, $user, false);

        if ($initiativeId !== null) {
            $baseQuery->where('initiative_id', $initiativeId);
        }

        // Pull all filter dimensions for the relevant users in ONE pass over
        // the users table instead of issuing six separate SELECT DISTINCT
        // queries against the same row set.
        $userIds = (clone $baseQuery)
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        $users = User::query()
            ->whereIn('id', $userIds)
            ->select([
                'state_of_residence',
                'account_type',
                'denomination',
                'rccg_region_id',
                'rccg_province_id',
            ])
            ->get();

        $states = $users
            ->pluck('state_of_residence')
            ->filter(fn ($v) => is_string($v) && $v !== '')
            ->unique()
            ->sort()
            ->values();

        $accountTypes = $users
            ->pluck('account_type')
            ->filter(fn ($v) => is_string($v) && $v !== '')
            ->unique()
            ->sort()
            ->values();

        $denominations = $users
            ->pluck('denomination')
            ->filter(fn ($v) => is_string($v) && $v !== '')
            ->unique()
            ->sort()
            ->values();

        $regionIds = $users->pluck('rccg_region_id')->filter()->unique()->values();
        $provinceIds = $users->pluck('rccg_province_id')->filter()->unique()->values();

        $regions = RccgRegion::query()
            ->whereIn('id', $regionIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedRegionId = $request->filled('rccg_region_id') ? $request->integer('rccg_region_id') : null;

        $provinces = RccgProvince::query()
            ->when($selectedRegionId, fn ($q) => $q->where('rccg_region_id', $selectedRegionId))
            ->whereIn('id', $provinceIds)
            ->orderBy('name')
            ->get(['id', 'name', 'rccg_region_id']);

        return [
            'states' => $states,
            'account_types' => $accountTypes,
            'denominations' => $denominations,
            'rccg_regions' => $regions,
            'rccg_provinces' => $provinces,
        ];
    }

    private function buildMonthlyTrend($query): Collection
    {
        // Aggregate daily rollups in SQL, then group the small day-buckets by
        // month in PHP. This avoids loading every outreach row into memory.
        $dailyRows = $query
            ->selectRaw('
                DATE(outreach_sessions.created_at) as day,
                COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
            ')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        return $dailyRows
            ->groupBy(fn ($row) => CarbonImmutable::parse($row->day)->format('Y-m'))
            ->map(fn ($group, $month) => [
                'month' => $month,
                'attendance' => (int) $group->sum('attendance'),
                'souls' => (int) $group->sum('souls'),
            ])
            ->values();
    }

    private function queueExport(Request $request, string $format)
    {
        $user = Auth::user();
        $exportToken = (string) Str::uuid();

        GenerateReportExport::dispatch(
            userId: (int) $user->id,
            format: $format,
            filters: $this->exportFiltersFromRequest($request),
            exportToken: $exportToken,
        );

        $payload = [
            'status' => 'queued',
            'message' => strtoupper($format).' export queued successfully.',
            'token' => $exportToken,
            'download_url' => route('reports.export.download', ['token' => $exportToken, 'format' => $format]),
        ];

        if ($request->expectsJson()) {
            return response()->json($payload, 202);
        }

        return back()
            ->with('success', $payload['message'])
            ->with('export_download_url', $payload['download_url'])
            ->with('export_token', $payload['token'])
            ->with('export_format', $format);
    }

    private function exportFiltersFromRequest(Request $request): array
    {
        $filters = [
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'initiative_id' => $request->input('initiative_id'),
            'user_state_of_residence' => $request->input('user_state_of_residence'),
            'account_type' => $request->input('account_type'),
            'denomination' => $request->input('denomination'),
            'is_rccg_member' => $request->input('is_rccg_member'),
            'rccg_region_id' => $request->input('rccg_region_id'),
            'rccg_province_id' => $request->input('rccg_province_id'),
        ];

        return array_filter($filters, fn ($value) => $value !== null && $value !== '');
    }

    private function exportDisk(): string
    {
        $disk = (string) config('filesystems.export_disk', env('EXPORT_DISK', 'local'));

        return is_array(config("filesystems.disks.{$disk}")) ? $disk : 'local';
    }
}
