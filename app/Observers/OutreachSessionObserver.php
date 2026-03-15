<?php

namespace App\Observers;

use App\Models\OutreachSession;
use Illuminate\Support\Facades\Cache;

class OutreachSessionObserver
{
    /**
     * Clear relevant caches when changes occur.
     */
    private function clearCaches(OutreachSession $session)
    {
        // 1. Super Admin Caches
        Cache::forget('dashboard_stats_super_admin');
        Cache::forget('dashboard_initiatives_performance');

        // 2. Light Bearer Cache
        Cache::forget("dashboard_stats_user_{$session->user_id}");

        // 3. State Coordinator Cache — clear by report_state_id (captured at submission time)
        if ($session->report_state_id) {
            Cache::forget("dashboard_stats_state_{$session->report_state_id}");
            Cache::forget("dashboard_leaderboard_state_{$session->report_state_id}");
        } elseif ($session->location_id) {
            // Fallback: derive from location for legacy rows without report_state_id
            $session->loadMissing('location');
            if ($session->location) {
                Cache::forget("dashboard_stats_state_{$session->location->state_id}");
                Cache::forget("dashboard_leaderboard_state_{$session->location->state_id}");
            }
        }

        // 4. NGO Partner Cache
        // We need the user to check partner_id. 
        $session->loadMissing('user');
        if ($session->user && $session->user->partner_id) {
            Cache::forget("dashboard_stats_partner_{$session->user->partner_id}");
            Cache::forget("dashboard_leaderboard_partner_{$session->user->partner_id}");
        }
    }

    /**
     * Handle the OutreachSession "created" event.
     */
    public function created(OutreachSession $outreachSession): void
    {
        $this->clearCaches($outreachSession);

        // 1. Big Outreach Alert
        if ($outreachSession->attendance >= 1000) {
            $admins = \App\Models\User::whereHas('role', function ($q) {
                $q->where('name', \App\Models\Role::SUPER_ADMIN);
            })->get();
            
            \Illuminate\Support\Facades\Notification::send($admins, new \App\Notifications\BigOutreachAlert($outreachSession));
        }

        // 2. Soul Winner Milestone Check
        $user = $outreachSession->user;
        if ($user) {
            $totalSouls = $user->outreachSessions()->sum('souls_saved');
            $milestones = [100, 500, 1000, 5000, 10000];

            foreach ($milestones as $milestone) {
                // Check if they just crossed the milestone
                // Previous total = Total - Current Session Souls
                // Simple logic: if total >= milestone AND (total - current) < milestone
                if ($totalSouls >= $milestone && ($totalSouls - $outreachSession->souls_saved) < $milestone) {
                    $user->notify(new \App\Notifications\SoulWinnerMilestone($milestone));
                    break; // Only notify the highest milestone reached in this session
                }
            }
        }
    }

    /**
     * Handle the OutreachSession "updated" event.
     */
    public function updated(OutreachSession $outreachSession): void
    {
        $this->clearCaches($outreachSession);
    }

    /**
     * Handle the OutreachSession "deleted" event.
     */
    public function deleted(OutreachSession $outreachSession): void
    {
        $this->clearCaches($outreachSession);
    }

    /**
     * Handle the OutreachSession "restored" event.
     */
    public function restored(OutreachSession $outreachSession): void
    {
        $this->clearCaches($outreachSession);
    }

    /**
     * Handle the OutreachSession "force deleted" event.
     */
    public function forceDeleted(OutreachSession $outreachSession): void
    {
        $this->clearCaches($outreachSession);
    }
}
