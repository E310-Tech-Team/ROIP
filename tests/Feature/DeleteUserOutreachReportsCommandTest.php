<?php

namespace Tests\Feature;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteUserOutreachReportsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_soft_deletes_only_the_target_users_reports(): void
    {
        $state = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Campus Fellowship',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create([
            'name' => 'Evening Outreach',
            'status' => 'active',
        ]);

        $targetUser = User::factory()->create([
            'name' => 'Champions Cathedral',
            'email' => 'rccgchampionscathedral@gmail.com',
        ]);
        $otherUser = User::factory()->create([
            'email' => 'other@example.com',
        ]);

        $targetReportA = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $targetUser->id,
            'attendance' => 35,
            'souls_saved' => 4,
            'rededications' => 1,
        ]);
        $targetReportB = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $targetUser->id,
            'attendance' => 18,
            'souls_saved' => 2,
            'rededications' => 0,
        ]);
        $otherReport = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $otherUser->id,
            'attendance' => 12,
            'souls_saved' => 1,
            'rededications' => 0,
        ]);

        $this->artisan('outreach:delete-user-reports', [
            'email' => 'rccgchampionscathedral@gmail.com',
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertSoftDeleted('outreach_sessions', ['id' => $targetReportA->id]);
        $this->assertSoftDeleted('outreach_sessions', ['id' => $targetReportB->id]);
        $this->assertDatabaseHas('outreach_sessions', [
            'id' => $otherReport->id,
            'deleted_at' => null,
        ]);
    }
}
