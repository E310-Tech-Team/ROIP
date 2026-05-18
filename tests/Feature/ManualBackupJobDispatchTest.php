<?php

namespace Tests\Feature;

use App\Jobs\RunDatabaseBackup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ManualBackupJobDispatchTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['label' => ucwords(str_replace('_', ' ', $roleName))]
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_manual_backup_endpoint_dispatches_run_database_backup_job(): void
    {
        Queue::fake();

        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($admin)
            ->post('/data-management/backup/manual')
            ->assertRedirect();

        Queue::assertPushed(RunDatabaseBackup::class, function (RunDatabaseBackup $job) {
            return $job->type === 'manual';
        });
    }
}
