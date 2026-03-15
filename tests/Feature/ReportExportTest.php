<?php

namespace Tests\Feature;

use App\Jobs\GenerateReportExport;
use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportExportTest extends TestCase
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

    public function test_pdf_export_request_is_queued(): void
    {
        Queue::fake();

        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $response = $this->actingAs($admin)->getJson('/reports/export/pdf?start_date=2026-01-01');

        $response->assertStatus(202)->assertJsonStructure([
            'status',
            'message',
            'token',
            'download_url',
        ]);

        Queue::assertPushed(GenerateReportExport::class, function (GenerateReportExport $job) use ($admin) {
            return $job->userId === $admin->id && $job->format === 'pdf';
        });
    }

    public function test_download_endpoint_returns_processing_when_export_is_missing(): void
    {
        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($admin)
            ->getJson('/reports/export/download/'.Str::uuid().'/csv')
            ->assertStatus(202)
            ->assertJson([
                'status' => 'processing',
            ]);
    }

    public function test_download_endpoint_returns_file_when_export_exists(): void
    {
        Storage::fake('local');
        config(['filesystems.export_disk' => 'local']);

        $admin = $this->userWithRole(Role::SUPER_ADMIN);
        $token = (string) Str::uuid();

        Storage::disk('local')->put("exports/{$token}.csv", "col1,col2\n1,2\n");

        $response = $this->actingAs($admin)->get('/reports/export/download/'.$token.'/csv');

        $response->assertOk();
        $response->assertHeader('content-disposition');
    }

    public function test_generate_report_export_job_creates_scoped_csv_file(): void
    {
        Storage::fake('local');
        config(['filesystems.export_disk' => 'local']);

        $state = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Campus',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create([
            'name' => 'Initiative',
            'status' => 'active',
        ]);

        $lightBearerRole = $this->role(Role::LIGHT_BEARER);
        $userA = User::factory()->create([
            'role_id' => $lightBearerRole->id,
            'state_id' => $state->id,
            'email' => 'usera@example.com',
        ]);
        $userB = User::factory()->create([
            'role_id' => $lightBearerRole->id,
            'state_id' => $state->id,
            'email' => 'userb@example.com',
        ]);

        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $userA->id,
            'attendance' => 25,
            'souls_saved' => 6,
            'rededications' => 1,
        ]);

        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $userB->id,
            'attendance' => 40,
            'souls_saved' => 9,
            'rededications' => 2,
        ]);

        $token = (string) Str::uuid();

        $job = new GenerateReportExport($userA->id, 'csv', [], $token);
        $job->handle();

        $path = "exports/{$token}.csv";
        Storage::disk('local')->assertExists($path);

        $content = Storage::disk('local')->get($path);

        $this->assertStringContainsString('usera@example.com', $content);
        $this->assertStringNotContainsString('userb@example.com', $content);
    }
}
