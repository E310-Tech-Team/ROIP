<?php

namespace App\Http\Controllers;

use App\Models\OutreachSession;
use App\Models\Initiative;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        
        // Determine analytics scope based on role
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return $this->superAdminAnalytics($request);
        } elseif ($user->hasRole(Role::STATE_COORDINATOR)) {
            return $this->stateCoordinatorAnalytics($request);
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            return $this->initiativeAdminAnalytics($request);
        }

        abort(403, 'Unauthorized access to analytics.');
    }

    private function superAdminAnalytics(Request $request): View
    {
        // Date range filter (default to last 12 months)
        $startDate = $request->input('start_date', Carbon::now()->subMonths(12)->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // Monthly trends
        $monthlyData = OutreachSession::whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw("strftime('%Y-%m', created_at) as month"),
                DB::raw('COUNT(*) as outreach_count'),
                DB::raw('SUM(souls_saved) as total_souls'),
                DB::raw('SUM(attendance) as total_attendance')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Initiative performance
        $initiativePerformance = Initiative::withCount(['outreachSessions as total_outreaches'])
            ->withSum('outreachSessions as total_souls', 'souls_saved')
            ->withSum('outreachSessions as total_attendance', 'attendance')
            ->orderByDesc('total_souls')
            ->get();

        // Geographic distribution (by state)
        $geoDistribution = OutreachSession::join('locations', 'outreach_sessions.location_id', '=', 'locations.id')
            ->join('states', 'locations.state_id', '=', 'states.id')
            ->whereBetween('outreach_sessions.created_at', [$startDate, $endDate])
            ->select(
                'states.name as state_name',
                DB::raw('COUNT(outreach_sessions.id) as outreach_count'),
                DB::raw('SUM(outreach_sessions.souls_saved) as total_souls')
            )
            ->groupBy('states.id', 'states.name')
            ->orderByDesc('total_souls')
            ->get();

        // Top performers (Light Bearers)
        $topPerformers = User::whereHas('role', fn($q) => $q->where('name', Role::LIGHT_BEARER))
            ->withCount('outreachSessions as total_outreaches')
            ->withSum('outreachSessions as total_souls', 'souls_saved')
            ->orderByDesc('outreach_sessions_sum_souls_saved')
            ->limit(10)
            ->get();

        // Growth metrics
        $currentMonth = OutreachSession::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->selectRaw('COUNT(*) as count, SUM(souls_saved) as souls')
            ->first();

        $lastMonth = OutreachSession::whereMonth('created_at', Carbon::now()->subMonth()->month)
            ->whereYear('created_at', Carbon::now()->subMonth()->year)
            ->selectRaw('COUNT(*) as count, SUM(souls_saved) as souls')
            ->first();

        $growthRate = $lastMonth->count > 0 
            ? (($currentMonth->count - $lastMonth->count) / $lastMonth->count) * 100 
            : 0;

        $soulsGrowthRate = $lastMonth->souls > 0 
            ? (($currentMonth->souls - $lastMonth->souls) / $lastMonth->souls) * 100 
            : 0;

        // Conversion metrics
        $conversionRate = OutreachSession::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('
                SUM(souls_saved) as total_souls,
                SUM(attendance) as total_attendance,
                COUNT(*) as total_sessions,
                AVG(souls_saved) as avg_souls_per_session
            ')
            ->first();

        // Quarterly comparison
        $currentQuarter = OutreachSession::whereBetween('created_at', [
            Carbon::now()->firstOfQuarter(),
            Carbon::now()->endOfQuarter()
        ])->selectRaw('COUNT(*) as count, SUM(souls_saved) as souls')->first();

        $lastQuarter = OutreachSession::whereBetween('created_at', [
            Carbon::now()->subQuarter()->firstOfQuarter(),
            Carbon::now()->subQuarter()->endOfQuarter()
        ])->selectRaw('COUNT(*) as count, SUM(souls_saved) as souls')->first();

        $quarterlyGrowth = $lastQuarter->souls > 0 
            ? (($currentQuarter->souls - $lastQuarter->souls) / $lastQuarter->souls) * 100 
            : 0;

        // Day of week performance
        $dayOfWeekData = OutreachSession::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw("
                CASE CAST(strftime('%w', created_at) AS INTEGER)
                    WHEN 0 THEN 'Sunday'
                    WHEN 1 THEN 'Monday'
                    WHEN 2 THEN 'Tuesday'
                    WHEN 3 THEN 'Wednesday'
                    WHEN 4 THEN 'Thursday'
                    WHEN 5 THEN 'Friday'
                    WHEN 6 THEN 'Saturday'
                END as day_name,
                COUNT(*) as session_count,
                SUM(souls_saved) as total_souls
            ")
            ->groupBy('day_name')
            ->get();

        return view('analytics.index', compact(
            'monthlyData',
            'initiativePerformance',
            'geoDistribution',
            'topPerformers',
            'growthRate',
            'soulsGrowthRate',
            'conversionRate',
            'quarterlyGrowth',
            'dayOfWeekData',
            'startDate',
            'endDate'
        ));
    }

    private function stateCoordinatorAnalytics(Request $request): View
    {
        $user = Auth::user();
        $stateId = $user->state_id;

        $startDate = $request->input('start_date', Carbon::now()->subMonths(12)->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // Monthly trends for this state
        $monthlyData = OutreachSession::whereHas('location', fn($q) => $q->where('state_id', $stateId))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw("strftime('%Y-%m', created_at) as month"),
                DB::raw('COUNT(*) as outreach_count'),
                DB::raw('SUM(souls_saved) as total_souls'),
                DB::raw('SUM(attendance) as total_attendance')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Top light bearers in this state
        $topPerformers = User::where('state_id', $stateId)
            ->whereHas('role', fn($q) => $q->where('name', Role::LIGHT_BEARER))
            ->withCount('outreachSessions as total_outreaches')
            ->withSum('outreachSessions as total_souls', 'souls_saved')
            ->orderByDesc('outreach_sessions_sum_souls_saved')
            ->limit(10)
            ->get();

        return view('analytics.state', compact(
            'monthlyData',
            'topPerformers',
            'startDate',
            'endDate'
        ));
    }

    private function initiativeAdminAnalytics(Request $request): View
    {
        $user = Auth::user();
        $initiativeIds = $user->accessibleInitiatives()->pluck('initiatives.id');

        $startDate = $request->input('start_date', Carbon::now()->subMonths(12)->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // Monthly trends for accessible initiatives
        $monthlyData = OutreachSession::whereIn('initiative_id', $initiativeIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw("strftime('%Y-%m', created_at) as month"),
                DB::raw('COUNT(*) as outreach_count'),
                DB::raw('SUM(souls_saved) as total_souls'),
                DB::raw('SUM(attendance) as total_attendance')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Initiative-specific performance
        $initiativePerformance = Initiative::whereIn('id', $initiativeIds)
            ->withCount(['outreachSessions as total_outreaches'])
            ->withSum('outreachSessions as total_souls', 'souls_saved')
            ->withSum('outreachSessions as total_attendance', 'attendance')
            ->get();

        return view('analytics.initiative', compact(
            'monthlyData',
            'initiativePerformance',
            'startDate',
            'endDate'
        ));
    }
}
