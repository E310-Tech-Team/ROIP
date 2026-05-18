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
use ZipArchive;

class ExportAllZipTest extends TestCase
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

    public function test_export_all_returns_zip_with_each_expected_csv_member(): void
    {
        $state = State::create(['name' => 'Lagos', 'code' => 'LA']);
        $location = Location::create([
            'name' => 'Main Campus',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create([
            'name' => 'Initiative One',
            'status' => 'active',
        ]);

        $reporter = $this->userWithRole(Role::LIGHT_BEARER, [
            'state_id' => $state->id,
            'email' => 'reporter@example.com',
        ]);

        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $reporter->id,
            'attendance' => 25,
            'souls_saved' => 6,
            'rededications' => 1,
        ]);

        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $response = $this->actingAs($admin)->get('/data-management/export/all');

        $response->assertOk();

        // Response::download() returns a BinaryFileResponse whose underlying
        // file is the streamed ZIP on disk. Inspect it directly.
        $baseResponse = $response->baseResponse;
        $this->assertInstanceOf(\Symfony\Component\HttpFoundation\BinaryFileResponse::class, $baseResponse);

        $zipPath = $baseResponse->getFile()->getPathname();
        $this->assertFileExists($zipPath);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);

        $expected = [
            'outreach_sessions.csv',
            'users.csv',
            'initiatives.csv',
            'locations.csv',
            'states.csv',
            'README.txt',
        ];

        foreach ($expected as $name) {
            $this->assertNotFalse($zip->locateName($name), "Missing {$name} in export ZIP.");
        }

        $outreachCsv = $zip->getFromName('outreach_sessions.csv');
        $this->assertStringContainsString('reporter@example.com', $outreachCsv);
        $this->assertStringContainsString('Initiative One', $outreachCsv);

        $statesCsv = $zip->getFromName('states.csv');
        $this->assertStringContainsString('Lagos', $statesCsv);

        $zip->close();
    }
}
