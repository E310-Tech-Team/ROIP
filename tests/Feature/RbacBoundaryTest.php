<?php

namespace Tests\Feature;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Partner;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacBoundaryTest extends TestCase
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

    public function test_light_bearer_cannot_access_user_management_or_data_management(): void
    {
        $user = $this->userWithRole(Role::LIGHT_BEARER);

        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/data-management')->assertForbidden();
    }

    public function test_state_coordinator_cannot_view_outreach_from_other_state(): void
    {
        $stateA = State::create(['name' => 'State A']);
        $stateB = State::create(['name' => 'State B']);

        $locationB = Location::create([
            'name' => 'Location B',
            'state_id' => $stateB->id,
            'type' => 'Campus',
        ]);

        $initiative = Initiative::create([
            'name' => 'Initiative',
            'status' => 'active',
        ]);

        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $stateB->id]);

        $session = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $locationB->id,
            'report_state_id' => $stateB->id,
            'user_id' => $reporter->id,
            'attendance' => 20,
            'souls_saved' => 5,
            'rededications' => 1,
        ]);

        $coordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $stateA->id]);

        $this->actingAs($coordinator)
            ->get('/outreach/'.$session->id)
            ->assertForbidden();
    }

    public function test_initiative_admin_cannot_view_outreach_for_unassigned_initiative(): void
    {
        $state = State::create(['name' => 'State']);
        $location = Location::create([
            'name' => 'Location',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);

        $initiativeA = Initiative::create(['name' => 'Initiative A', 'status' => 'active']);
        $initiativeB = Initiative::create(['name' => 'Initiative B', 'status' => 'active']);

        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $state->id]);

        $session = OutreachSession::create([
            'initiative_id' => $initiativeB->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporter->id,
            'attendance' => 15,
            'souls_saved' => 3,
            'rededications' => 0,
        ]);

        $initiativeAdmin = $this->userWithRole(Role::INITIATIVE_ADMIN);
        $initiativeAdmin->accessibleInitiatives()->attach($initiativeA->id);

        $this->actingAs($initiativeAdmin)
            ->get('/outreach/'.$session->id)
            ->assertForbidden();
    }

    public function test_partner_admin_cannot_view_outreach_from_other_partner(): void
    {
        $state = State::create(['name' => 'State']);
        $location = Location::create([
            'name' => 'Location',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);

        $initiative = Initiative::create(['name' => 'Initiative', 'status' => 'active']);

        $partnerA = Partner::create(['name' => 'Partner A']);
        $partnerB = Partner::create(['name' => 'Partner B']);

        $reporter = $this->userWithRole(Role::LIGHT_BEARER, [
            'state_id' => $state->id,
            'partner_id' => $partnerB->id,
        ]);

        $session = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporter->id,
            'attendance' => 11,
            'souls_saved' => 2,
            'rededications' => 1,
        ]);

        $partnerAdmin = $this->userWithRole(Role::PARTNER_ADMIN, [
            'partner_id' => $partnerA->id,
        ]);

        $this->actingAs($partnerAdmin)
            ->get('/outreach/'.$session->id)
            ->assertForbidden();
    }
}
