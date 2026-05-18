<?php

namespace App\Http\Controllers;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\RccgProvince;
use App\Models\RccgRegion;
use App\Models\State;
use App\Models\User;
use App\Models\Role;
use App\Services\Analytics\OutreachAnalyticsQuery;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        // Gate-based authorization keeps the role list in one place
        // (AppServiceProvider) rather than repeated across controllers.
        $this->authorize('view-analytics');

        $user = $request->user();

        $filters = OutreachAnalyticsQuery::filtersFromRequest($request);
        [$startDate, $endDate] = $this->parseDateRange($request);
        [$prevStartDate, $prevEndDate] = $this->previousPeriod($startDate, $endDate);

        // Base query includes role scoping + selected filters (excluding date range)
        $base = OutreachAnalyticsQuery::applyFilters(OutreachAnalyticsQuery::base($user), $filters);

        $current = OutreachAnalyticsQuery::applyDateRange(clone $base, $startDate, $endDate);
        $previous = OutreachAnalyticsQuery::applyDateRange(clone $base, $prevStartDate, $prevEndDate);

        $currentTotals = (clone $current)->selectRaw('
            COUNT(outreach_sessions.id) as sessions,
            COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
            COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls,
            COALESCE(SUM(outreach_sessions.rededications), 0) as rededications
        ')->first();

        $prevTotals = (clone $previous)->selectRaw('
            COUNT(outreach_sessions.id) as sessions,
            COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
            COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls,
            COALESCE(SUM(outreach_sessions.rededications), 0) as rededications
        ')->first();

        $kpis = $this->buildKpis($currentTotals, $prevTotals);
        $kpiCards = [
            ['key' => 'sessions', 'label' => 'Sessions', 'type' => 'int'],
            ['key' => 'souls', 'label' => 'Souls Saved', 'type' => 'int'],
            ['key' => 'attendance', 'label' => 'Attendance', 'type' => 'int'],
            ['key' => 'conversion', 'label' => 'Conversion Rate', 'type' => 'pct1'],
            ['key' => 'rededications', 'label' => 'Rededications', 'type' => 'int'],
            ['key' => 'avg_souls_per_session', 'label' => 'Avg Souls / Session', 'type' => 'num1'],
        ];

        $activeReporters = (clone $current)->selectRaw('COUNT(DISTINCT outreach_sessions.user_id) as c')->value('c') ?? 0;
        $newReporters = $this->countNewReporters(clone $base, $startDate, $endDate);

        // Time series
        $timeSeries = $this->timeSeries(clone $current, $filters['grain']);

        // Breakdowns
        $initiativeStats = $this->initiativeBreakdown(clone $current);
        $geoStats = $this->geoBreakdown(clone $current, $user);
        $topPerformers = $this->topPerformers(clone $current);
        $rccgSplit = $this->rccgMembershipSplit(clone $current);
        [$rccgRegionStats, $rccgProvinceStats] = $this->rccgDirectoryBreakdown(clone $current);
        $accountTypeStats = $this->accountTypeBreakdown(clone $current);
        $dataQuality = $this->dataQuality(clone $current);

        // Filter option lists (role-safe)
        $availableInitiatives = $this->availableInitiatives($user);
        $availableStates = ($user->hasRole(Role::SUPER_ADMIN) || $user->hasRole(Role::INITIATIVE_ADMIN) || $user->hasRole(Role::PARTNER_ADMIN))
            ? State::orderBy('name')->get()
            : collect();

        // Location list should be constrained; for Super Admin it is optional until state selected.
        $stateForLocations = null;
        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            $stateForLocations = $user->state_id;
        } elseif (($user->hasRole(Role::SUPER_ADMIN) || $user->hasRole(Role::INITIATIVE_ADMIN) || $user->hasRole(Role::PARTNER_ADMIN)) && !empty($filters['state_id'])) {
            $stateForLocations = $filters['state_id'];
        }
        $availableLocations = $stateForLocations ? Location::where('state_id', $stateForLocations)->orderBy('name')->get() : collect();

        $availableUsers = $this->availableUsers($user);
        $rccgRegions = RccgRegion::orderBy('name')->get();
        $rccgProvinces = RccgProvince::select(['id', 'name', 'rccg_region_id'])->orderBy('name')->get();

        return view('analytics.index', [
            'user' => $user,
            'filters' => $filters,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'prevStartDate' => $prevStartDate,
            'prevEndDate' => $prevEndDate,
            'kpis' => $kpis,
            'kpiCards' => $kpiCards,
            'activeReporters' => (int) $activeReporters,
            'newReporters' => (int) $newReporters,
            'timeSeries' => $timeSeries,
            'initiativeStats' => $initiativeStats,
            'geoStats' => $geoStats,
            'topPerformers' => $topPerformers,
            'rccgSplit' => $rccgSplit,
            'rccgRegionStats' => $rccgRegionStats,
            'rccgProvinceStats' => $rccgProvinceStats,
            'accountTypeStats' => $accountTypeStats,
            'dataQuality' => $dataQuality,
            'availableInitiatives' => $availableInitiatives,
            'availableStates' => $availableStates,
            'availableLocations' => $availableLocations,
            'availableUsers' => $availableUsers,
            'rccgRegions' => $rccgRegions,
            'rccgProvinces' => $rccgProvinces,
        ]);
    }

    private function parseDateRange(Request $request): array
    {
        $tz = config('app.timezone', 'UTC');
        $rawStart = $request->input('start_date');
        $rawEnd = $request->input('end_date');

        $start = $rawStart ? CarbonImmutable::parse($rawStart, $tz)->startOfDay() : CarbonImmutable::now($tz)->subDays(90)->startOfDay();
        $end = $rawEnd ? CarbonImmutable::parse($rawEnd, $tz)->endOfDay() : CarbonImmutable::now($tz)->endOfDay();

        if ($end->lessThan($start)) {
            [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
        }

        return [$start, $end];
    }

    private function previousPeriod(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $days = $start->diffInDays($end) + 1;
        $prevEnd = $start->subDay()->endOfDay();
        $prevStart = $start->subDays($days)->startOfDay();
        return [$prevStart, $prevEnd];
    }

    private function buildKpis(object $current, object $previous): array
    {
        $curSessions = (int) ($current->sessions ?? 0);
        $curAttendance = (int) ($current->attendance ?? 0);
        $curSouls = (int) ($current->souls ?? 0);
        $curRededications = (int) ($current->rededications ?? 0);
        $curConversion = $curAttendance > 0 ? ($curSouls / $curAttendance) * 100 : 0.0;

        $prevSessions = (int) ($previous->sessions ?? 0);
        $prevAttendance = (int) ($previous->attendance ?? 0);
        $prevSouls = (int) ($previous->souls ?? 0);
        $prevRededications = (int) ($previous->rededications ?? 0);
        $prevConversion = $prevAttendance > 0 ? ($prevSouls / $prevAttendance) * 100 : 0.0;

        $delta = fn (float $cur, float $prev) => $prev > 0 ? (($cur - $prev) / $prev) * 100 : ($cur > 0 ? 100.0 : 0.0);

        return [
            'sessions' => ['value' => $curSessions, 'delta_pct' => $delta($curSessions, $prevSessions)],
            'attendance' => ['value' => $curAttendance, 'delta_pct' => $delta($curAttendance, $prevAttendance)],
            'souls' => ['value' => $curSouls, 'delta_pct' => $delta($curSouls, $prevSouls)],
            'rededications' => ['value' => $curRededications, 'delta_pct' => $delta($curRededications, $prevRededications)],
            'conversion' => ['value' => $curConversion, 'delta_pct' => $delta($curConversion, $prevConversion)],
            'avg_souls_per_session' => ['value' => $curSessions > 0 ? ($curSouls / $curSessions) : 0.0, 'delta_pct' => 0.0],
        ];
    }

    private function timeSeries($q, string $grain): array
    {
        // SQL groups by DATE(created_at), collapsing millions of rows down to
        // at most ~one row per day. Day buckets are then aggregated up into
        // week/month buckets in PHP using the same iso-week semantics as
        // before, so the public output shape is unchanged.
        $dailyRows = $q->selectRaw('
                DATE(outreach_sessions.created_at) as day,
                COUNT(outreach_sessions.id) as sessions,
                COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls,
                COALESCE(SUM(outreach_sessions.rededications), 0) as rededications
            ')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $buckets = [];

        foreach ($dailyRows as $row) {
            $timestamp = CarbonImmutable::parse($row->day);
            $bucket = match ($grain) {
                'day' => $timestamp->format('Y-m-d'),
                'week' => sprintf('%s-W%02d', $timestamp->isoWeekYear(), $timestamp->isoWeek()),
                default => $timestamp->format('Y-m'),
            };

            if (!isset($buckets[$bucket])) {
                $buckets[$bucket] = [
                    'bucket' => $bucket,
                    'sessions' => 0,
                    'attendance' => 0,
                    'souls' => 0,
                    'rededications' => 0,
                    'conversion_rate' => 0.0,
                ];
            }

            $buckets[$bucket]['sessions'] += (int) $row->sessions;
            $buckets[$bucket]['attendance'] += (int) $row->attendance;
            $buckets[$bucket]['souls'] += (int) $row->souls;
            $buckets[$bucket]['rededications'] += (int) $row->rededications;
        }

        ksort($buckets);

        foreach ($buckets as &$bucketRow) {
            $bucketRow['conversion_rate'] = $bucketRow['attendance'] > 0
                ? ($bucketRow['souls'] / $bucketRow['attendance']) * 100
                : 0.0;
        }
        unset($bucketRow);

        return array_values($buckets);
    }

    private function initiativeBreakdown($q): array
    {
        $rows = $q->selectRaw('
                initiatives.id as initiative_id,
                initiatives.name as initiative_name,
                COUNT(outreach_sessions.id) as sessions,
                COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
            ')
            ->groupBy('initiatives.id', 'initiatives.name')
            ->orderByDesc('souls')
            ->get();

        return $rows->map(function ($r) {
            $attendance = (int) $r->attendance;
            $souls = (int) $r->souls;
            return [
                'initiative_id' => (int) $r->initiative_id,
                'name' => $r->initiative_name,
                'sessions' => (int) $r->sessions,
                'attendance' => $attendance,
                'souls' => $souls,
                'conversion_rate' => $attendance > 0 ? ($souls / $attendance) * 100 : 0.0,
            ];
        })->all();
    }

    private function geoBreakdown($q, User $user): array
    {
        // Super Admin: group by state. State Coordinator: group by location. Initiative Admin: group by state.
        $group = 'state';
        if ($user->hasRole(Role::STATE_COORDINATOR)) $group = 'location';

        if ($group === 'location') {
            $rows = $q->selectRaw('
                    locations.id as location_id,
                    locations.name as label,
                    COUNT(outreach_sessions.id) as sessions,
                    COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                    COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
                ')
                ->groupBy('locations.id', 'locations.name')
                ->orderByDesc('souls')
                ->limit(15)
                ->get();
        } else {
            $rows = $q->selectRaw('
                    states.id as state_id,
                    states.name as label,
                    COUNT(outreach_sessions.id) as sessions,
                    COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                    COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
                ')
                ->groupBy('states.id', 'states.name')
                ->orderByDesc('souls')
                ->limit(15)
                ->get();
        }

        return $rows->map(function ($r) {
            $attendance = (int) $r->attendance;
            $souls = (int) $r->souls;
            return [
                'label' => $r->label,
                'sessions' => (int) $r->sessions,
                'attendance' => $attendance,
                'souls' => $souls,
                'conversion_rate' => $attendance > 0 ? ($souls / $attendance) * 100 : 0.0,
            ];
        })->all();
    }

    private function topPerformers($q): array
    {
        $rows = $q->whereNotNull('users.role_id')
            ->selectRaw('
                users.id as user_id,
                users.name as name,
                users.email as email,
                COUNT(outreach_sessions.id) as sessions,
                COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
            ')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('souls')
            ->limit(10)
            ->get();

        return $rows->map(function ($r) {
            $attendance = (int) $r->attendance;
            $souls = (int) $r->souls;
            return [
                'user_id' => (int) $r->user_id,
                'name' => $r->name,
                'email' => $r->email,
                'sessions' => (int) $r->sessions,
                'attendance' => $attendance,
                'souls' => $souls,
                'conversion_rate' => $attendance > 0 ? ($souls / $attendance) * 100 : 0.0,
            ];
        })->all();
    }

    private function rccgMembershipSplit($q): array
    {
        $rows = $q->selectRaw('
                users.is_rccg_member as is_rccg_member,
                COUNT(outreach_sessions.id) as sessions,
                COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
            ')
            ->groupBy('users.is_rccg_member')
            ->orderBy('users.is_rccg_member')
            ->get();

        // Normalize to always include both buckets for charts.
        $byKey = [];
        foreach ($rows as $r) {
            $k = (string) ((int) ($r->is_rccg_member ?? 0));
            $byKey[$k] = [
                'label' => ((int) $r->is_rccg_member) === 1 ? 'RCCG' : 'Non-RCCG',
                'sessions' => (int) $r->sessions,
                'attendance' => (int) $r->attendance,
                'souls' => (int) $r->souls,
            ];
        }

        return [
            $byKey['1'] ?? ['label' => 'RCCG', 'sessions' => 0, 'attendance' => 0, 'souls' => 0],
            $byKey['0'] ?? ['label' => 'Non-RCCG', 'sessions' => 0, 'attendance' => 0, 'souls' => 0],
        ];
    }

    private function rccgDirectoryBreakdown($q): array
    {
        $regionRows = (clone $q)
            ->where('users.is_rccg_member', '=', 1)
            ->whereNotNull('users.rccg_region_id')
            ->selectRaw('
                rccg_regions.id as region_id,
                rccg_regions.name as name,
                COUNT(outreach_sessions.id) as sessions,
                COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
            ')
            ->groupBy('rccg_regions.id', 'rccg_regions.name')
            ->orderByDesc('souls')
            ->limit(15)
            ->get();

        $provinceRows = (clone $q)
            ->where('users.is_rccg_member', '=', 1)
            ->whereNotNull('users.rccg_province_id')
            ->selectRaw('
                rccg_provinces.id as province_id,
                rccg_provinces.name as name,
                rccg_regions.name as region_name,
                COUNT(outreach_sessions.id) as sessions,
                COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
            ')
            ->groupBy('rccg_provinces.id', 'rccg_provinces.name', 'rccg_regions.name')
            ->orderByDesc('souls')
            ->limit(15)
            ->get();

        $mapRow = function ($r, array $extra = []) {
            $attendance = (int) $r->attendance;
            $souls = (int) $r->souls;
            return array_merge([
                'name' => $r->name,
                'sessions' => (int) $r->sessions,
                'attendance' => $attendance,
                'souls' => $souls,
                'conversion_rate' => $attendance > 0 ? ($souls / $attendance) * 100 : 0.0,
            ], $extra);
        };

        return [
            $regionRows->map(fn ($r) => $mapRow($r, ['region_id' => (int) $r->region_id]))->all(),
            $provinceRows->map(fn ($r) => $mapRow($r, [
                'province_id' => (int) $r->province_id,
                'region_name' => $r->region_name,
            ]))->all(),
        ];
    }

    private function accountTypeBreakdown($q): array
    {
        $rows = $q->selectRaw('
                COALESCE(users.account_type, "unknown") as account_type,
                COUNT(outreach_sessions.id) as sessions,
                COALESCE(SUM(outreach_sessions.attendance), 0) as attendance,
                COALESCE(SUM(outreach_sessions.souls_saved), 0) as souls
            ')
            ->groupBy('account_type')
            ->orderByDesc('souls')
            ->get();

        return $rows->map(function ($r) {
            $attendance = (int) $r->attendance;
            $souls = (int) $r->souls;
            return [
                'account_type' => $r->account_type,
                'sessions' => (int) $r->sessions,
                'attendance' => $attendance,
                'souls' => $souls,
                'conversion_rate' => $attendance > 0 ? ($souls / $attendance) * 100 : 0.0,
            ];
        })->all();
    }

    private function dataQuality($q): array
    {
        $notesCond = "(outreach_sessions.notes IS NOT NULL AND LENGTH(TRIM(outreach_sessions.notes)) > 0)";
        $customCond = "(outreach_sessions.session_data IS NOT NULL AND outreach_sessions.session_data NOT IN ('[]', '{}'))";

        $row = $q->selectRaw("
                COUNT(outreach_sessions.id) as sessions,
                SUM(CASE WHEN {$notesCond} THEN 1 ELSE 0 END) as with_notes,
                SUM(CASE WHEN {$customCond} THEN 1 ELSE 0 END) as with_custom
            ")->first();

        $sessions = (int) ($row->sessions ?? 0);
        $withNotes = (int) ($row->with_notes ?? 0);
        $withCustom = (int) ($row->with_custom ?? 0);

        return [
            'sessions' => $sessions,
            'with_notes' => $withNotes,
            'with_custom' => $withCustom,
            'with_notes_pct' => $sessions > 0 ? ($withNotes / $sessions) * 100 : 0.0,
            'with_custom_pct' => $sessions > 0 ? ($withCustom / $sessions) * 100 : 0.0,
        ];
    }

    private function countNewReporters($base, CarbonImmutable $start, CarbonImmutable $end): int
    {
        // Count users whose first submission within the scoped+filtered universe falls in the date window.
        $rows = $base->selectRaw('outreach_sessions.user_id as user_id, MIN(outreach_sessions.created_at) as first_at')
            ->groupBy('outreach_sessions.user_id')
            ->havingRaw('first_at BETWEEN ? AND ?', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->get();

        return $rows->count();
    }

    private function availableInitiatives(User $user)
    {
        if ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            return $user->accessibleInitiatives()->orderBy('name')->get();
        }
        return Initiative::orderBy('name')->get();
    }

    private function availableUsers(User $user)
    {
        // This is for the analytics filter dropdown (not the report data itself).
        $q = User::query()->orderBy('name');

        if ($user->hasRole(Role::STATE_COORDINATOR)) {
            if (!$user->state_id) {
                return collect();
            }
            $q->whereIn('id', function ($sub) use ($user) {
                $sub->from('outreach_sessions')
                    ->join('locations', 'locations.id', '=', 'outreach_sessions.location_id')
                    ->select('outreach_sessions.user_id')
                    ->whereNull('outreach_sessions.deleted_at')
                    ->whereRaw('COALESCE(outreach_sessions.report_state_id, locations.state_id) = ?', [$user->state_id])
                    ->distinct();
            });
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            // Users with sessions in the initiatives the admin can access.
            $initiativeIds = $user->accessibleInitiatives()->pluck('initiatives.id')->values()->all();
            if (count($initiativeIds) === 0) {
                return collect();
            }
            $q->whereIn('id', function ($sub) use ($initiativeIds) {
                $sub->from('outreach_sessions')
                    ->select('user_id')
                    ->whereNull('deleted_at')
                    ->whereIn('initiative_id', $initiativeIds)
                    ->distinct();
            });
        }

        return $q->get();
    }
}
