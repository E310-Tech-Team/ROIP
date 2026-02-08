<?php

namespace App\Http\Controllers;

use App\Models\OutreachSession;
use App\Models\RccgProvince;
use App\Models\RccgRegion;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = $this->buildQuery($request, $user);
        $filterOptions = $this->buildFilterOptions($request, $user);

        // Summary Totals
        // Use clone to avoid modifying the base query for subsequent aggregates
        $stats = [
            'total_attendance' => (clone $query)->sum('attendance'),
            'total_souls' => (clone $query)->sum('souls_saved'),
            'total_rededications' => (clone $query)->sum('rededications'),
            'total_sessions' => (clone $query)->count(),
        ];

        // Monthly Trend Data
        // Note: SQLite uses strftime, MySQL uses DATE_FORMAT. Assuming SQLite/Production compatibility needed.
        // For portability, we might want to do grouping in PHP if dataset is small, but SQL is faster.
        // Using raw SQL for date grouping. 
        $dbDriver = DB::connection()->getDriverName();
        $monthGroup = $dbDriver === 'sqlite' ? 'strftime("%Y-%m", created_at)' : 'DATE_FORMAT(created_at, "%Y-%m")';
        
        $trendData = (clone $query)
            ->select(
                DB::raw("$monthGroup as month"),
                DB::raw('SUM(attendance) as attendance'),
                DB::raw('SUM(souls_saved) as souls')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Initiative Breakdown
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
        $user = Auth::user();
        $query = $this->buildQuery($request, $user);
        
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

        $recentSessions = (clone $query)->with([
            'initiative',
            'location.state',
            'user.rccgRegion',
            'user.rccgProvince',
        ])->latest()->limit(50)->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf', compact('stats', 'initiativeStats', 'recentSessions'));
        return $pdf->download('reach4christ-report.pdf');
    }

    public function exportCsv(Request $request)
    {
        $user = Auth::user();
        $query = $this->buildQuery($request, $user)->with([
            'initiative',
            'location.state',
            'user.rccgRegion',
            'user.rccgProvince',
        ]);

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=reach4christ_data.csv",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = [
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
        ];

        $callback = function() use($query, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            $query->chunk(100, function($sessions) use($file) {
                foreach ($sessions as $session) {
                    $row = [
                        $session->created_at->format('Y-m-d H:i'),
                        $session->initiative->name ?? 'N/A',
                        $session->location->name ?? 'N/A',
                        $session->location?->state?->name ?? 'N/A',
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
                        $session->rededications
                    ];
                    fputcsv($file, $row);
                }
            });
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function showInitiative(Request $request, int $id)
    {
        $initiative = \App\Models\Initiative::findOrFail($id);
        $user = Auth::user();

        // Security Check: Can this user view this initiative?
        if (!$this->canViewInitiative($user, $initiative)) {
            abort(403, 'Unauthorized access to this initiative report.');
        }

        // Base Query
        $query = $this->buildQuery($request, $user);
        $query->where('initiative_id', $initiative->id);

        // Stats
        $stats = [
            'total_attendance' => (clone $query)->sum('attendance'),
            'total_souls' => (clone $query)->sum('souls_saved'),
            'total_rededications' => (clone $query)->sum('rededications'),
            'total_sessions' => (clone $query)->count(),
        ];

        // Trend Data
        $dbDriver = DB::connection()->getDriverName();
        $monthGroup = $dbDriver === 'sqlite' ? 'strftime("%Y-%m", created_at)' : 'DATE_FORMAT(created_at, "%Y-%m")';
        
        $trendData = (clone $query)
            ->select(
                DB::raw("$monthGroup as month"),
                DB::raw('SUM(attendance) as attendance'),
                DB::raw('SUM(souls_saved) as souls')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // State Breakdown (New Feature for Initiative Report)
        $stateStats = (clone $query)
            ->join('locations', 'locations.id', '=', 'outreach_sessions.location_id')
            ->join('states', 'states.id', '=', 'locations.state_id')
            ->select(
                'states.name',
                DB::raw('SUM(outreach_sessions.attendance) as attendance'),
                DB::raw('SUM(outreach_sessions.souls_saved) as souls')
            )
            ->groupBy('states.name')
            ->orderByDesc('attendance')
            ->limit(10) // Top 10 states
            ->get();

        $recentSessions = (clone $query)->with('location.state', 'user')->latest()->limit(50)->get();

        $filterOptions = $this->buildFilterOptions($request, $user, $initiative->id);

        return view('reports.initiative', compact('initiative', 'stats', 'trendData', 'stateStats', 'recentSessions', 'filterOptions'));
    }

    private function canViewInitiative($user, $initiative)
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) return true;
        if ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            return $user->accessibleInitiatives->contains($initiative->id);
        }
        // Other roles might see it if they have data for it, but for simplicity, let's allow read if they have access to reports page generally + scoping takes care of data privacy.
        // Actually, buildQuery already scopes data. So we just need to ensure the user isn't probing an ID outside their scope if they're strict.
        // For now, allow relying on buildQuery to return 0 data if not allowed.
        return true; 
    }

    private function buildQuery(Request $request, $user, bool $applyRegistrationFilters = true)
    {
        $query = OutreachSession::query();

        // 1. Role Scoping
        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            $query->whereHas('location', function ($q) use ($user) {
                $q->where('state_id', $user->state_id);
            });
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $initiativeIds = $user->accessibleInitiatives->pluck('id');
            $query->whereIn('initiative_id', $initiativeIds);
        } elseif ($user->hasRole(Role::LIGHT_BEARER)) {
            $query->where('user_id', $user->id);
        } elseif ($user->hasRole(Role::NGO_ADMIN)) {
            $query->whereHas('user', function ($q) use ($user) {
                $q->where('partner_id', $user->partner_id);
            });
        }

        // 2. Date Filtering
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // 3. Initiative Filtering
        if ($request->filled('initiative_id')) {
            $query->where('initiative_id', $request->initiative_id);
        }

        // 4. User Registration Filtering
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

        $userIds = (clone $baseQuery)
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        $states = User::query()
            ->whereIn('id', $userIds)
            ->whereNotNull('state_of_residence')
            ->where('state_of_residence', '<>', '')
            ->select('state_of_residence')
            ->distinct()
            ->orderBy('state_of_residence')
            ->pluck('state_of_residence');

        $accountTypes = User::query()
            ->whereIn('id', $userIds)
            ->whereNotNull('account_type')
            ->where('account_type', '<>', '')
            ->select('account_type')
            ->distinct()
            ->orderBy('account_type')
            ->pluck('account_type');

        $denominations = User::query()
            ->whereIn('id', $userIds)
            ->whereNotNull('denomination')
            ->where('denomination', '<>', '')
            ->select('denomination')
            ->distinct()
            ->orderBy('denomination')
            ->pluck('denomination');

        $regionIds = User::query()
            ->whereIn('id', $userIds)
            ->whereNotNull('rccg_region_id')
            ->pluck('rccg_region_id')
            ->unique();

        $provinceIds = User::query()
            ->whereIn('id', $userIds)
            ->whereNotNull('rccg_province_id')
            ->pluck('rccg_province_id')
            ->unique();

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
}
