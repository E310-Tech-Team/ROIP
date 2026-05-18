<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Initiative;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class StatsController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = Auth::user();

        if ($user->hasRole(Role::LIGHT_BEARER)) {
            return response()->json($this->getLightBearerStats($user));
        } elseif ($user->hasRole(Role::STATE_COORDINATOR)) {
            return response()->json($this->getStateCoordinatorStats($user));
        } elseif ($user->hasRole(Role::SUPER_ADMIN) || $user->hasRole(Role::PARTNER_ADMIN)) {
            return response()->json($this->getSuperAdminStats());
        }
        
        // Default fallthrough (or add other roles)
        return response()->json(['message' => 'Stats not available for this role via API yet.']);
    }

    private function getLightBearerStats($user)
    {
        return Cache::remember("dashboard_stats_user_{$user->id}", 300, function () use ($user) {
            return [
                'my_souls' => $user->outreachSessions()->sum('souls_saved'),
                'my_outreaches' => $user->outreachSessions()->count(),
                'my_reach' => $user->outreachSessions()->sum('attendance'),
            ];
        });
    }

    private function getStateCoordinatorStats($user)
    {
        $stateId = $user->state_id;
        return Cache::remember("dashboard_stats_state_{$stateId}", 600, function () use ($stateId) {
            $reportedInState = fn ($q) => $q
                ->where('outreach_sessions.report_state_id', $stateId)
                ->orWhere(function ($q) use ($stateId) {
                    $q->whereNull('outreach_sessions.report_state_id')
                        ->whereHas('location', fn ($lq) => $lq->where('state_id', $stateId));
                });

            return [
                'total_souls' => OutreachSession::where($reportedInState)->sum('souls_saved'),
                'total_outreaches' => OutreachSession::where($reportedInState)->count(),
                'active_lbs' => User::where('state_id', $stateId)->whereHas('role', fn($q) => $q->where('name', Role::LIGHT_BEARER))->count(),
            ];
        });
    }

    private function getSuperAdminStats()
    {
        return Cache::remember('dashboard_stats_super_admin', 600, function () {
            return [
                'total_souls' => OutreachSession::sum('souls_saved'),
                'total_outreaches' => OutreachSession::count(),
                'active_light_bearers' => User::whereHas('role', fn($q) => $q->where('name', Role::LIGHT_BEARER))->count(),
                'active_initiatives' => Initiative::where('status', 'active')->count(),
            ];
        });
    }
}
