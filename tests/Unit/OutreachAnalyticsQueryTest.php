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
}

