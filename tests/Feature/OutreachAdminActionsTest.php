<?php

namespace Tests\Feature;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutreachAdminActionsTest extends TestCase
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

    private function createOutreachFor(User $reporter, array $attributes = []): OutreachSession
    {
        $state = State::firstOrCreate(['name' => 'Lagos']);
        $location = Location::firstOrCreate([
            'name' => 'Main Campus',
            'state_id' => $state->id,
        ], [
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create([
            'name' => $attributes['initiative_name'] ?? 'Campus Drive',
            'status' => 'active',
        ]);

        return OutreachSession::create(array_merge([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporter->id,
            'attendance' => 20,
            'souls_saved' => 5,
            'rededications' => 1,
        ], $attributes));
    }

    public function test_light_bearer_cannot_delete_their_own_report(): void
    {
        $reporter = $this->userWithRole(Role::LIGHT_BEARER);
        $session = $this->createOutreachFor($reporter);

        $this->actingAs($reporter)
            ->delete('/outreach/'.$session->id)
            ->assertForbidden();

        $this->assertDatabaseHas('outreach_sessions', [
            'id' => $session->id,
            'deleted_at' => null,
        ]);
    }

    public function test_super_admin_can_delete_any_report(): void
    {
        $reporter = $this->userWithRole(Role::LIGHT_BEARER);
        $admin = $this->userWithRole(Role::SUPER_ADMIN);
        $session = $this->createOutreachFor($reporter);

        $this->actingAs($admin)
            ->delete('/outreach/'.$session->id)
            ->assertRedirect('/outreach/history');

        $this->assertSoftDeleted('outreach_sessions', [
            'id' => $session->id,
        ]);
    }

    public function test_super_admin_can_filter_outreach_history_by_user(): void
    {
        $admin = $this->userWithRole(Role::SUPER_ADMIN);
        $reporterA = $this->userWithRole(Role::LIGHT_BEARER, [
            'name' => 'Reporter A',
            'email' => 'reporter-a@example.com',
        ]);
        $reporterB = $this->userWithRole(Role::LIGHT_BEARER, [
            'name' => 'Reporter B',
            'email' => 'reporter-b@example.com',
        ]);

        $this->createOutreachFor($reporterA, ['initiative_name' => 'Alpha Initiative']);
        $this->createOutreachFor($reporterB, ['initiative_name' => 'Beta Initiative']);

        $this->actingAs($admin)
            ->get('/outreach/history?user_id='.$reporterA->id)
            ->assertOk()
            ->assertViewHas('sessions', function ($sessions) use ($reporterA) {
                return $sessions->getCollection()->pluck('user_id')->unique()->values()->all() === [$reporterA->id];
            });
    }
}
