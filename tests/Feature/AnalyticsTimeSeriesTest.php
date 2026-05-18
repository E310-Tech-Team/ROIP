<?php

namespace Tests\Feature;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTimeSeriesTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $name): Role
    {
        return Role::firstOrCreate(
            ['name' => $name],
            ['label' => ucwords(str_replace('_', ' ', $name))]
        );
    }

    private function userWithRole(string $roleName, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role_id' => $this->role($roleName)->id,
        ], $attributes));
    }

    private function setupWorld(): array
    {
        $state = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Campus',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);
        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $state->id]);

        return [$state, $location, $initiative, $reporter];
    }

    private function createSession(array $world, CarbonImmutable $when, int $attendance, int $souls, int $rededications = 0): void
    {
        [$state, $location, $initiative, $reporter] = $world;

        $session = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporter->id,
            'attendance' => $attendance,
            'souls_saved' => $souls,
            'rededications' => $rededications,
        ]);

        // Force the created_at timestamp explicitly so we can verify bucketing.
        OutreachSession::where('id', $session->id)->update(['created_at' => $when->toDateTimeString()]);
    }

    public function test_monthly_grain_collapses_days_in_same_month_into_one_bucket(): void
    {
        $world = $this->setupWorld();

        $this->createSession($world, CarbonImmutable::create(2026, 3, 1, 10, 0, 0), 50, 10);
        $this->createSession($world, CarbonImmutable::create(2026, 3, 15, 10, 0, 0), 30, 5);
        $this->createSession($world, CarbonImmutable::create(2026, 4, 2, 10, 0, 0), 20, 4);

        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $response = $this->actingAs($admin)->get('/analytics?start_date=2026-01-01&end_date=2026-12-31&grain=month');
        $response->assertOk();

        $series = $response->viewData('timeSeries');

        $byBucket = collect($series)->keyBy('bucket');
        $this->assertSame(80, $byBucket->get('2026-03')['attendance']);
        $this->assertSame(15, $byBucket->get('2026-03')['souls']);
        $this->assertSame(2,  $byBucket->get('2026-03')['sessions']);
        $this->assertSame(20, $byBucket->get('2026-04')['attendance']);
        $this->assertSame(1,  $byBucket->get('2026-04')['sessions']);
    }

    public function test_daily_grain_returns_one_bucket_per_distinct_date(): void
    {
        $world = $this->setupWorld();

        $this->createSession($world, CarbonImmutable::create(2026, 3, 10, 8, 0, 0), 40, 8);
        $this->createSession($world, CarbonImmutable::create(2026, 3, 10, 20, 0, 0), 60, 12);
        $this->createSession($world, CarbonImmutable::create(2026, 3, 11, 11, 0, 0), 25, 5);

        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $response = $this->actingAs($admin)->get('/analytics?start_date=2026-03-01&end_date=2026-03-31&grain=day');
        $response->assertOk();

        $series = $response->viewData('timeSeries');
        $byBucket = collect($series)->keyBy('bucket');

        $this->assertSame(2, $byBucket->get('2026-03-10')['sessions']);
        $this->assertSame(100, $byBucket->get('2026-03-10')['attendance']);
        $this->assertSame(20, $byBucket->get('2026-03-10')['souls']);
        $this->assertSame(1, $byBucket->get('2026-03-11')['sessions']);
    }

    public function test_weekly_grain_groups_iso_week(): void
    {
        $world = $this->setupWorld();

        // 2026-03-09 (Mon) and 2026-03-15 (Sun) belong to the same ISO week.
        $this->createSession($world, CarbonImmutable::create(2026, 3, 9, 10, 0, 0), 10, 2);
        $this->createSession($world, CarbonImmutable::create(2026, 3, 15, 10, 0, 0), 30, 6);
        // 2026-03-16 starts the next ISO week.
        $this->createSession($world, CarbonImmutable::create(2026, 3, 16, 10, 0, 0), 20, 4);

        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $response = $this->actingAs($admin)->get('/analytics?start_date=2026-01-01&end_date=2026-12-31&grain=week');
        $response->assertOk();

        $series = $response->viewData('timeSeries');
        $buckets = collect($series)->pluck('bucket')->all();

        $this->assertContains('2026-W11', $buckets);
        $this->assertContains('2026-W12', $buckets);

        $byBucket = collect($series)->keyBy('bucket');
        $this->assertSame(2, $byBucket->get('2026-W11')['sessions']);
        $this->assertSame(40, $byBucket->get('2026-W11')['attendance']);
        $this->assertSame(1, $byBucket->get('2026-W12')['sessions']);
    }

    public function test_report_monthly_trend_uses_sql_grouping(): void
    {
        $world = $this->setupWorld();

        $this->createSession($world, CarbonImmutable::create(2026, 2, 1, 10, 0, 0), 50, 10);
        $this->createSession($world, CarbonImmutable::create(2026, 2, 28, 10, 0, 0), 30, 6);
        $this->createSession($world, CarbonImmutable::create(2026, 4, 5, 10, 0, 0), 15, 3);

        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $response = $this->actingAs($admin)->get('/reports');
        $response->assertOk();

        $trend = $response->viewData('trendData');
        $byMonth = collect($trend)->keyBy('month');

        $this->assertSame(80, $byMonth->get('2026-02')['attendance']);
        $this->assertSame(16, $byMonth->get('2026-02')['souls']);
        $this->assertSame(15, $byMonth->get('2026-04')['attendance']);
    }
}
