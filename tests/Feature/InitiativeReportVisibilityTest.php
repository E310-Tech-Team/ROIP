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

class InitiativeReportVisibilityTest extends TestCase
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

    public function test_super_admin_can_view_any_initiative_report(): void
    {
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);
        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($admin)->get('/reports/initiative/'.$initiative->id)->assertOk();
    }

    public function test_initiative_admin_can_only_view_assigned_initiative_reports(): void
    {
        $assigned = Initiative::create(['name' => 'Assigned', 'status' => 'active']);
        $other = Initiative::create(['name' => 'Other', 'status' => 'active']);

        $admin = $this->userWithRole(Role::INITIATIVE_ADMIN);
        $admin->accessibleInitiatives()->attach($assigned->id);

        $this->actingAs($admin)->get('/reports/initiative/'.$assigned->id)->assertOk();
        $this->actingAs($admin)->get('/reports/initiative/'.$other->id)->assertForbidden();
    }

    public function test_state_coordinator_without_state_cannot_view_initiative_report(): void
    {
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);
        $coordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => null]);

        $this->actingAs($coordinator)->get('/reports/initiative/'.$initiative->id)->assertForbidden();
    }

    public function test_state_coordinator_with_state_can_view_initiative_report(): void
    {
        $state = State::create(['name' => 'Lagos']);
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);
        $coordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $state->id]);

        $this->actingAs($coordinator)->get('/reports/initiative/'.$initiative->id)->assertOk();
    }

    public function test_partner_admin_without_partner_cannot_view_initiative_report(): void
    {
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);
        $admin = $this->userWithRole(Role::PARTNER_ADMIN, ['partner_id' => null]);

        $this->actingAs($admin)->get('/reports/initiative/'.$initiative->id)->assertForbidden();
    }

    public function test_partner_admin_with_partner_can_view_initiative_report(): void
    {
        $partner = Partner::create(['name' => 'Partner A']);
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);
        $admin = $this->userWithRole(Role::PARTNER_ADMIN, ['partner_id' => $partner->id]);

        $this->actingAs($admin)->get('/reports/initiative/'.$initiative->id)->assertOk();
    }

    public function test_light_bearer_can_only_view_initiative_they_reported_on(): void
    {
        $state = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Campus',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);

        $own = Initiative::create(['name' => 'Mine', 'status' => 'active']);
        $other = Initiative::create(['name' => 'Other', 'status' => 'active']);

        $lb = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $state->id]);

        OutreachSession::create([
            'initiative_id' => $own->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $lb->id,
            'attendance' => 10,
            'souls_saved' => 1,
        ]);

        $this->actingAs($lb)->get('/reports/initiative/'.$own->id)->assertOk();
        $this->actingAs($lb)->get('/reports/initiative/'.$other->id)->assertForbidden();
    }
}
