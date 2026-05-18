<?php

namespace App\Http\Controllers;

use App\Models\Initiative;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return $this->superAdminDashboard();
        } elseif ($user->hasRole(Role::PARTNER_ADMIN)) {
            return $this->partnerAdminDashboard($user);
        } elseif ($user->hasRole(Role::STATE_COORDINATOR)) {
            return $this->stateCoordinatorDashboard($user);
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            return $this->initiativeAdminDashboard($user);
        } else {
            return $this->lightBearerDashboard($user);
        }
    }

    private function superAdminDashboard()
    {
        $stats = \Illuminate\Support\Facades\Cache::remember('dashboard_stats_super_admin', 600, function () {
            return [
                'total_souls' => OutreachSession::sum('souls_saved'),
                'total_outreaches' => OutreachSession::count(),
                'active_light_bearers' => User::whereHas('role', fn($q) => $q->where('name', Role::LIGHT_BEARER))->count(),
                'active_initiatives' => Initiative::where('status', 'active')->count(),
            ];
        });

        // Initiatives performance - Cached for 10 mins
        $initiatives = \Illuminate\Support\Facades\Cache::remember('dashboard_initiatives_performance', 600, function () {
            return Initiative::withCount(['outreachSessions as total_outreaches'])
                ->withSum('outreachSessions as total_souls', 'souls_saved')
                ->orderByDesc('total_souls')
                ->get();
        });

        // Recent System Logs (Keep real-time or short cache)
        $recent_users = User::latest()->limit(5)->get();

        return view('dashboard.super_admin', compact('stats', 'initiatives', 'recent_users'));
    }

    private function stateCoordinatorDashboard($user)
    {
        $stateId = $user->state_id;
        $cacheKey = "dashboard_stats_state_{$stateId}";

        // Scope every state-coordinator query by the *reported* state, falling
        // back to the location's state for legacy rows without report_state_id.
        $reportedInState = fn ($q) => $q
            ->where('outreach_sessions.report_state_id', $stateId)
            ->orWhere(function ($q) use ($stateId) {
                $q->whereNull('outreach_sessions.report_state_id')
                    ->whereHas('location', fn ($lq) => $lq->where('state_id', $stateId));
            });

        $stats = \Illuminate\Support\Facades\Cache::remember($cacheKey, 600, function () use ($stateId, $reportedInState) {
            return [
                'total_souls' => OutreachSession::where($reportedInState)->sum('souls_saved'),
                'total_outreaches' => OutreachSession::where($reportedInState)->count(),
                'active_lbs' => User::where('state_id', $stateId)->whereHas('role', fn($q) => $q->where('name', Role::LIGHT_BEARER))->count(),
            ];
        });

        $leaderboard = \Illuminate\Support\Facades\Cache::remember("dashboard_leaderboard_state_{$stateId}", 600, function () use ($stateId) {
            return User::where('state_id', $stateId)
                ->whereHas('role', fn($q) => $q->where('name', Role::LIGHT_BEARER))
                ->withCount('outreachSessions')
                ->withSum('outreachSessions as souls_saved', 'souls_saved')
                ->orderByDesc('souls_saved')
                ->limit(10)
                ->get();
        });

        $recent_outreaches = OutreachSession::where($reportedInState)
            ->with('user', 'initiative', 'location')
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard.state_coordinator', compact('stats', 'leaderboard', 'recent_outreaches'));
    }

    private function initiativeAdminDashboard($user)
    {
        // Get initiative IDs assigned to this admin
        $initiativeIds = $user->accessibleInitiatives->pluck('id');
        // Create a unique cache key based on the sorted initiative IDs (array signature)
        $cacheKeySignature = md5(json_encode($initiativeIds->sort()->values()->toArray()));
        
        $stats = \Illuminate\Support\Facades\Cache::remember("dashboard_stats_init_admin_{$user->id}_{$cacheKeySignature}", 600, function () use ($initiativeIds) {
            return [
                'total_souls' => OutreachSession::whereIn('initiative_id', $initiativeIds)->sum('souls_saved'),
                'total_outreaches' => OutreachSession::whereIn('initiative_id', $initiativeIds)->count(),
                'my_initiatives_count' => $initiativeIds->count(),
            ];
        });

        $initiative_performance = \Illuminate\Support\Facades\Cache::remember("dashboard_perf_init_admin_{$user->id}_{$cacheKeySignature}", 600, function () use ($user) {
            return $user->accessibleInitiatives()
                ->withCount('outreachSessions')
                ->withSum('outreachSessions as souls_saved', 'souls_saved')
                ->get();
        });

        $recent_outreaches = OutreachSession::whereIn('initiative_id', $initiativeIds)
            ->with('user', 'initiative', 'location')
            ->latest()
            ->limit(10)
            ->get();

        return view('dashboard.initiative_admin', compact('stats', 'initiative_performance', 'recent_outreaches'));
    }

    private function partnerAdminDashboard($user)
    {
        $partnerId = $user->partner_id;

        if (!$partnerId) {
            $stats = [
                'total_souls' => 0,
                'total_outreaches' => 0,
                'active_members' => 0,
            ];

            return view('dashboard.ngo_admin', [
                'stats' => $stats,
                'leaderboard' => collect(),
                'recent_outreaches' => collect(),
            ]);
        }

        $stats = \Illuminate\Support\Facades\Cache::remember("dashboard_stats_partner_{$partnerId}", 600, function () use ($partnerId) {
            return [
                'total_souls' => OutreachSession::whereHas('user', fn($q) => $q->where('partner_id', $partnerId))->sum('souls_saved'),
                'total_outreaches' => OutreachSession::whereHas('user', fn($q) => $q->where('partner_id', $partnerId))->count(),
                'active_members' => User::where('partner_id', $partnerId)->count(),
            ];
        });

        $leaderboard = \Illuminate\Support\Facades\Cache::remember("dashboard_leaderboard_partner_{$partnerId}", 600, function () use ($partnerId) {
            return User::where('partner_id', $partnerId)
                ->withCount('outreachSessions')
                ->withSum('outreachSessions as souls_saved', 'souls_saved')
                ->orderByDesc('souls_saved')
                ->limit(10)
                ->get();
        });

        $recent_outreaches = OutreachSession::whereHas('user', fn($q) => $q->where('partner_id', $partnerId))
            ->with('user', 'initiative', 'location')
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard.ngo_admin', compact('stats', 'leaderboard', 'recent_outreaches'));
    }

    private function lightBearerDashboard($user)
    {
        // Personal dashboard should be fast but we can cache the aggregates
        $stats = \Illuminate\Support\Facades\Cache::remember("dashboard_stats_user_{$user->id}", 300, function () use ($user) {
            return [
                'my_souls' => $user->outreachSessions()->sum('souls_saved'),
                'my_outreaches' => $user->outreachSessions()->count(),
                'my_reach' => $user->outreachSessions()->sum('attendance'),
            ];
        });

        $my_history = $user->outreachSessions()->with('initiative', 'location')->latest()->limit(5)->get();

        return view('dashboard.light_bearer', compact('stats', 'my_history'));
    }
}
