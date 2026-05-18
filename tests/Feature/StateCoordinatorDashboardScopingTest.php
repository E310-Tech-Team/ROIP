<?php

namespace Tests\Feature;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StateCoordinatorDashboardScopingTest extends TestCase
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

    public function test_dashboard_counts_outreach_reported_in_state_even_when_location_is_elsewhere(): void
    {
        $ogun = State::create(['name' => 'Ogun']);
        $anambra = State::create(['name' => 'Anambra']);

        // Location is physically in Anambra, but the outreach is REPORTED for Ogun.
        $locationInAnambra = Location::create([
            'name' => 'Awka Outreach Point',
            'state_id' => $anambra->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create(['name' => 'State Missions', 'status' => 'active']);

        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $ogun->id]);

        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $locationInAnambra->id,
            'report_state_id' => $ogun->id,
            'user_id' => $reporter->id,
            'attendance' => 30,
            'souls_saved' => 8,
        ]);

        $ogunCoordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $ogun->id]);

        $response = $this->actingAs($ogunCoordinator)->get('/dashboard');
        $response->assertOk();
        $response->assertViewHas('stats', function (array $stats) {
            return $stats['total_souls'] === 8 && $stats['total_outreaches'] === 1;
        });
    }

    public function test_legacy_rows_without_report_state_id_fall_back_to_location_state(): void
    {
        $lagos = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Main Campus',
            'state_id' => $lagos->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);

        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $lagos->id]);

        $session = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $lagos->id,
            'user_id' => $reporter->id,
            'attendance' => 12,
            'souls_saved' => 3,
        ]);

        // Simulate a legacy row by clearing report_state_id directly.
        OutreachSession::where('id', $session->id)->update(['report_state_id' => null]);

        $coordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $lagos->id]);

        $response = $this->actingAs($coordinator)->get('/dashboard');
        $response->assertOk();
        $response->assertViewHas('stats', function (array $stats) {
            return $stats['total_souls'] === 3 && $stats['total_outreaches'] === 1;
        });
    }

    public function test_api_stats_endpoint_uses_report_state_with_location_fallback(): void
    {
        $ogun = State::create(['name' => 'Ogun']);
        $anambra = State::create(['name' => 'Anambra']);

        $locationInAnambra = Location::create([
            'name' => 'Awka',
            'state_id' => $anambra->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);

        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $ogun->id]);

        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $locationInAnambra->id,
            'report_state_id' => $ogun->id,
            'user_id' => $reporter->id,
            'attendance' => 30,
            'souls_saved' => 8,
        ]);

        $ogunCoordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $ogun->id]);

        Sanctum::actingAs($ogunCoordinator);

        $response = $this->getJson('/api/v1/stats/dashboard');
        $response->assertOk();
        $response->assertJson([
            'total_souls' => 8,
            'total_outreaches' => 1,
        ]);
    }
}
