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

class PartnerAdminDashboardTest extends TestCase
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

    public function test_partner_admin_dashboard_only_includes_partner_scoped_data(): void
    {
        $state = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Campus',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create([
            'name' => 'Campus Drive',
            'status' => 'active',
        ]);

        $partnerA = Partner::create(['name' => 'Partner A']);
        $partnerB = Partner::create(['name' => 'Partner B']);

        $reporterA = $this->userWithRole(Role::LIGHT_BEARER, [
            'state_id' => $state->id,
            'partner_id' => $partnerA->id,
        ]);
        $reporterB = $this->userWithRole(Role::LIGHT_BEARER, [
            'state_id' => $state->id,
            'partner_id' => $partnerB->id,
        ]);

        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporterA->id,
            'attendance' => 30,
            'souls_saved' => 10,
            'rededications' => 2,
        ]);
        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporterB->id,
            'attendance' => 500,
            'souls_saved' => 200,
            'rededications' => 50,
        ]);

        $partnerAdmin = $this->userWithRole(Role::PARTNER_ADMIN, [
            'partner_id' => $partnerA->id,
        ]);

        $response = $this->actingAs($partnerAdmin)->get('/dashboard');

        $response->assertOk();
        $response->assertViewIs('dashboard.ngo_admin');
        $response->assertViewHas('stats', function (array $stats) {
            return $stats['total_souls'] === 10
                && $stats['total_outreaches'] === 1
                && $stats['active_members'] === 2; // reporterA + the partner admin themselves
        });
    }

    public function test_partner_admin_without_partner_id_sees_empty_dashboard(): void
    {
        $partnerAdmin = $this->userWithRole(Role::PARTNER_ADMIN, [
            'partner_id' => null,
        ]);

        $response = $this->actingAs($partnerAdmin)->get('/dashboard');

        $response->assertOk();
        $response->assertViewIs('dashboard.ngo_admin');
        $response->assertViewHas('stats', function (array $stats) {
            return $stats['total_souls'] === 0
                && $stats['total_outreaches'] === 0;
        });
    }
}
