<?php

namespace App\Services\Analytics;

use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OutreachAnalyticsQuery
{
    /**
     * Build the base query with joins needed for common analytics dimensions.
     * Note: this returns a Query Builder (not Eloquent) for predictable grouping/aggregation.
     */
    public static function base(User $user): Builder
    {
        $q = DB::table('outreach_sessions')
            ->whereNull('outreach_sessions.deleted_at')
            ->join('initiatives', 'outreach_sessions.initiative_id', '=', 'initiatives.id')
            ->join('locations', 'outreach_sessions.location_id', '=', 'locations.id')
            ->leftJoin('states', function ($join) {
                // Analytics state must come from the state reported on the outreach.
                // For legacy rows without report_state_id, fallback to location.state_id.
                $join->on('states.id', '=', DB::raw('COALESCE(outreach_sessions.report_state_id, locations.state_id)'));
            })
            ->join('users', 'outreach_sessions.user_id', '=', 'users.id')
            ->leftJoin('rccg_regions', 'users.rccg_region_id', '=', 'rccg_regions.id')
            ->leftJoin('rccg_provinces', 'users.rccg_province_id', '=', 'rccg_provinces.id');

        // Role scope
        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            if (!$user->state_id) {
                return $q->whereRaw('1=0');
            }
            $q->whereRaw('COALESCE(outreach_sessions.report_state_id, locations.state_id) = ?', [$user->state_id]);
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $initiativeIds = $user->accessibleInitiatives()->pluck('initiatives.id')->values()->all();
            if (count($initiativeIds) === 0) {
                return $q->whereRaw('1=0');
            }
            $q->whereIn('outreach_sessions.initiative_id', $initiativeIds);
        }

        return $q;
    }

    public static function applyDateRange(Builder $q, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $q->whereBetween('outreach_sessions.created_at', [$start->toDateTimeString(), $end->toDateTimeString()]);
    }

    /**
     * Apply user-selected filters (beyond role scoping).
     */
    public static function applyFilters(Builder $q, array $filters): Builder
    {
        if (!empty($filters['initiative_ids'])) {
            $q->whereIn('outreach_sessions.initiative_id', $filters['initiative_ids']);
        }

        if (!empty($filters['state_id'])) {
            $q->whereRaw('COALESCE(outreach_sessions.report_state_id, locations.state_id) = ?', [$filters['state_id']]);
        }

        if (!empty($filters['location_id'])) {
            $q->where('outreach_sessions.location_id', '=', $filters['location_id']);
        }

        if (!empty($filters['user_id'])) {
            $q->where('outreach_sessions.user_id', '=', $filters['user_id']);
        }

        if ($filters['is_rccg_member'] !== null) {
            $q->where('users.is_rccg_member', '=', (int) $filters['is_rccg_member']);
        }

        if (!empty($filters['rccg_region_id'])) {
            $q->where('users.rccg_region_id', '=', $filters['rccg_region_id']);
        }

        if (!empty($filters['rccg_province_id'])) {
            $q->where('users.rccg_province_id', '=', $filters['rccg_province_id']);
        }

        if (!empty($filters['account_type'])) {
            $q->where('users.account_type', '=', $filters['account_type']);
        }

        if (!empty($filters['min_attendance'])) {
            $q->where('outreach_sessions.attendance', '>=', $filters['min_attendance']);
        }

        if (!empty($filters['min_souls'])) {
            $q->where('outreach_sessions.souls_saved', '>=', $filters['min_souls']);
        }

        return $q;
    }

    /**
     * Parse and normalize filters from request (role-safe: state/initiative restrictions should be applied by base()).
     *
     * @return array{
     *   grain:string,
     *   initiative_ids:int[],
     *   state_id:int|null,
     *   location_id:int|null,
     *   user_id:int|null,
     *   is_rccg_member:bool|null,
     *   rccg_region_id:int|null,
     *   rccg_province_id:int|null,
     *   account_type:string|null,
     *   min_attendance:int|null,
     *   min_souls:int|null,
     * }
     */
    public static function filtersFromRequest(Request $request): array
    {
        $grain = $request->input('grain', 'month');
        if (!in_array($grain, ['day', 'week', 'month'], true)) {
            $grain = 'month';
        }

        $initiativeIds = $request->input('initiative_ids', []);
        if (is_string($initiativeIds)) {
            $initiativeIds = array_filter(explode(',', $initiativeIds));
        }
        if (!is_array($initiativeIds)) {
            $initiativeIds = [];
        }
        $initiativeIds = array_values(array_unique(array_map('intval', array_filter($initiativeIds, fn ($v) => $v !== '' && $v !== null))));

        $stateId = $request->filled('state_id') ? (int) $request->input('state_id') : null;
        $locationId = $request->filled('location_id') ? (int) $request->input('location_id') : null;
        $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;

        $isRccgMember = null;
        if ($request->filled('is_rccg_member')) {
            $raw = $request->input('is_rccg_member');
            if ($raw === '1' || $raw === 1 || $raw === true) {
                $isRccgMember = true;
            }
            if ($raw === '0' || $raw === 0 || $raw === false) {
                $isRccgMember = false;
            }
        }

        $rccgRegionId = $request->filled('rccg_region_id') ? (int) $request->input('rccg_region_id') : null;
        $rccgProvinceId = $request->filled('rccg_province_id') ? (int) $request->input('rccg_province_id') : null;

        $accountType = $request->filled('account_type') ? (string) $request->input('account_type') : null;
        if ($accountType !== null && !in_array($accountType, ['individual', 'group', 'church'], true)) {
            $accountType = null;
        }

        $minAttendance = $request->filled('min_attendance') ? max(0, (int) $request->input('min_attendance')) : null;
        $minSouls = $request->filled('min_souls') ? max(0, (int) $request->input('min_souls')) : null;

        return [
            'grain' => $grain,
            'initiative_ids' => $initiativeIds,
            'state_id' => $stateId,
            'location_id' => $locationId,
            'user_id' => $userId,
            'is_rccg_member' => $isRccgMember,
            'rccg_region_id' => $rccgRegionId,
            'rccg_province_id' => $rccgProvinceId,
            'account_type' => $accountType,
            'min_attendance' => $minAttendance,
            'min_souls' => $minSouls,
        ];
    }
}
