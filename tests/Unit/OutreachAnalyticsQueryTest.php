<?php

namespace Tests\Unit;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use App\Services\Analytics\OutreachAnalyticsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutreachAnalyticsQueryTest extends TestCase
{
    use RefreshDatabase;

    private function createRole(string $name): Role
    {
        return Role::create([
            'name' => $name,
            'label' => ucwords(str_replace('_', ' ', $name)),
        ]);
    }

    public function test_state_coordinator_scope_limits_to_their_state(): void
    {
        $stateRole = $this->createRole(Role::STATE_COORDINATOR);
        $lbRole = $this->createRole(Role::LIGHT_BEARER);

        $stateA = State::create(['name' => 'State A']);
        $stateB = State::create(['name' => 'State B']);

        $locA = Location::create(['name' => 'Loc A', 'state_id' => $stateA->id, 'type' => 'Campus']);
        $locB = Location::create(['name' => 'Loc B', 'state_id' => $stateB->id, 'type' => 'Campus']);

        $init = Initiative::create(['name' => 'Initiative 1', 'status' => 'active']);

        $reporterA = User::factory()->create(['role_id' => $lbRole->id, 'state_id' => $stateA->id]);
        $reporterB = User::factory()->create(['role_id' => $lbRole->id, 'state_id' => $stateB->id]);

        OutreachSession::create(['initiative_id' => $init->id, 'location_id' => $locA->id, 'report_state_id' => $stateA->id, 'user_id' => $reporterA->id, 'attendance' => 10, 'souls_saved' => 1]);
        OutreachSession::create(['initiative_id' => $init->id, 'location_id' => $locA->id, 'report_state_id' => $stateA->id, 'user_id' => $reporterA->id, 'attendance' => 5, 'souls_saved' => 0]);
        OutreachSession::create(['initiative_id' => $init->id, 'location_id' => $locB->id, 'report_state_id' => $stateB->id, 'user_id' => $reporterB->id, 'attendance' => 7, 'souls_saved' => 2]);

        $coordinator = User::factory()->create(['role_id' => $stateRole->id, 'state_id' => $stateA->id]);

        $count = OutreachAnalyticsQuery::base($coordinator)->count();
        $this->assertSame(2, $count);
    }

    public function test_state_coordinator_with_no_state_sees_nothing(): void
    {
        $stateRole = $this->createRole(Role::STATE_COORDINATOR);
        $coordinator = User::factory()->create(['role_id' => $stateRole->id, 'state_id' => null]);

        $count = OutreachAnalyticsQuery::base($coordinator)->count();
        $this->assertSame(0, $count);
    }

    public function test_initiative_admin_scope_limits_to_assigned_initiatives(): void
    {
        $initRole = $this->createRole(Role::INITIATIVE_ADMIN);
        $lbRole = $this->createRole(Role::LIGHT_BEARER);

        $state = State::create(['name' => 'State']);
        $loc = Location::create(['name' => 'Loc', 'state_id' => $state->id, 'type' => 'Campus']);

        $init1 = Initiative::create(['name' => 'Init 1', 'status' => 'active']);
        $init2 = Initiative::create(['name' => 'Init 2', 'status' => 'active']);

        $reporter = User::factory()->create(['role_id' => $lbRole->id, 'state_id' => $state->id]);

        OutreachSession::create(['initiative_id' => $init1->id, 'location_id' => $loc->id, 'report_state_id' => $state->id, 'user_id' => $reporter->id, 'attendance' => 10, 'souls_saved' => 1]);
        OutreachSession::create(['initiative_id' => $init2->id, 'location_id' => $loc->id, 'report_state_id' => $state->id, 'user_id' => $reporter->id, 'attendance' => 10, 'souls_saved' => 1]);

        $admin = User::factory()->create(['role_id' => $initRole->id]);
        $admin->accessibleInitiatives()->attach($init1->id);

        $count = OutreachAnalyticsQuery::base($admin)->count();
        $this->assertSame(1, $count);
    }

    public function test_initiative_admin_with_no_assignments_sees_nothing(): void
    {
        $initRole = $this->createRole(Role::INITIATIVE_ADMIN);
        $admin = User::factory()->create(['role_id' => $initRole->id]);

        $count = OutreachAnalyticsQuery::base($admin)->count();
        $this->assertSame(0, $count);
    }

    public function test_analytics_state_dimension_uses_reported_state_not_reporter_state(): void
    {
        $stateRole = $this->createRole(Role::STATE_COORDINATOR);
        $lbRole = $this->createRole(Role::LIGHT_BEARER);

        $ogun = State::create(['name' => 'Ogun']);
        $anambra = State::create(['name' => 'Anambra']);

        $locationInAnambra = Location::create([
            'name' => 'Awka Outreach Point',
            'state_id' => $anambra->id,
            'type' => 'Campus',
        ]);

        $initiative = Initiative::create([
            'name' => 'State Missions',
            'status' => 'active',
        ]);

        // Reporter account is Ogun, but reported outreach is Anambra.
        $reporter = User::factory()->create([
            'role_id' => $lbRole->id,
            'state_id' => $ogun->id,
        ]);

        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $locationInAnambra->id,
            'report_state_id' => $anambra->id,
            'user_id' => $reporter->id,
            'attendance' => 30,
            'souls_saved' => 8,
        ]);

        $ogunCoordinator = User::factory()->create([
            'role_id' => $stateRole->id,
            'state_id' => $ogun->id,
        ]);
        $anambraCoordinator = User::factory()->create([
            'role_id' => $stateRole->id,
            'state_id' => $anambra->id,
        ]);

        $this->assertSame(0, OutreachAnalyticsQuery::base($ogunCoordinator)->count());
        $this->assertSame(1, OutreachAnalyticsQuery::base($anambraCoordinator)->count());
    }

    public function test_soft_deleted_outreach_sessions_are_excluded_from_analytics(): void
    {
        $superAdminRole = $this->createRole(Role::SUPER_ADMIN);
        $lbRole = $this->createRole(Role::LIGHT_BEARER);

        $state = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Main Campus',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create([
            'name' => 'Campus Missions',
            'status' => 'active',
        ]);

        $reporter = User::factory()->create([
            'role_id' => $lbRole->id,
            'state_id' => $state->id,
        ]);

        $activeSession = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporter->id,
            'attendance' => 25,
            'souls_saved' => 5,
        ]);
        $deletedSession = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporter->id,
            'attendance' => 40,
            'souls_saved' => 8,
        ]);

        $deletedSession->delete();

        $admin = User::factory()->create([
            'role_id' => $superAdminRole->id,
        ]);

        $sessionIds = OutreachAnalyticsQuery::base($admin)
            ->select('outreach_sessions.id')
            ->pluck('outreach_sessions.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->assertSame([$activeSession->id], $sessionIds);
    }
}
