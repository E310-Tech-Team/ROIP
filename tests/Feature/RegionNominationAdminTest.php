<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\RccgRegion;
use App\Models\RegionNomination;
use App\Models\RegionNominee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionNominationAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName], ['label' => ucwords(str_replace('_', ' ', $roleName))]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function nominationFor(string $regionName): RegionNomination
    {
        $region = RccgRegion::create(['name' => $regionName]);
        $nomination = RegionNomination::create([
            'rccg_region_id' => $region->id,
            'reference' => 'NOM-'.strtoupper(substr(md5($regionName), 0, 4)),
            'submitter_name' => 'Pastor Submitter',
            'submitter_phone' => '+2348099999999',
        ]);
        foreach (array_keys(RegionNominee::POSITIONS) as $order => $key) {
            $nomination->nominees()->create([
                'position' => $key,
                'position_order' => $order + 1,
                'full_name' => "Name {$key}",
                'phone' => '+23480000000'.$order.'0',
            ]);
        }

        return $nomination;
    }

    public function test_guests_and_non_super_admins_cannot_access_admin_pages(): void
    {
        $nomination = $this->nominationFor('REGION 1');

        $this->get('/admin/nominations')->assertRedirect('/login');
        $this->get('/admin/nominations/export')->assertRedirect('/login');

        $lightBearer = $this->userWithRole(Role::LIGHT_BEARER);
        $this->actingAs($lightBearer)->get('/admin/nominations')->assertForbidden();
        $this->actingAs($lightBearer)->get('/admin/nominations/export')->assertForbidden();
        $this->actingAs($lightBearer)->delete("/admin/nominations/{$nomination->id}")->assertForbidden();
        $this->assertSame(1, RegionNomination::count());
    }

    public function test_super_admin_sees_submissions_and_pending_regions(): void
    {
        $this->nominationFor('REGION 1');
        RccgRegion::create(['name' => 'REGION 2']);
        RccgRegion::firstOrCreate(['name' => 'R4C Team']);

        $response = $this->actingAs($this->userWithRole(Role::SUPER_ADMIN))->get('/admin/nominations');

        $response->assertOk();
        $response->assertSee('REGION 1');
        $response->assertSee('Pastor Submitter');
        $response->assertSee('Name vice_chairman');
        $response->assertSee('Not yet submitted');
        $response->assertSee('REGION 2');
        $response->assertDontSee('R4C Team');
        $response->assertViewHas('pendingRegions', fn ($regions) => $regions->pluck('name')->all() === ['REGION 2']);
    }

    public function test_super_admin_can_export_csv(): void
    {
        $this->nominationFor('REGION 1');

        $response = $this->actingAs($this->userWithRole(Role::SUPER_ADMIN))->get('/admin/nominations/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Region,Reference', $csv);
        $this->assertStringContainsString('REGION 1', $csv);
        $this->assertStringContainsString('Name chairman', $csv);
        $this->assertStringContainsString('+2348099999999', $csv);
    }

    public function test_reset_frees_the_region_and_writes_an_audit_log(): void
    {
        $nomination = $this->nominationFor('REGION 1');
        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($admin)->delete("/admin/nominations/{$nomination->id}")
            ->assertRedirect(route('admin.nominations.index'));

        $this->assertSame(0, RegionNomination::count());
        $this->assertSame(0, RegionNominee::count());
        $log = AuditLog::where('action', 'nomination_reset')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('REGION 1', $log->old_values['region']);
        $this->assertSame($nomination->reference, $log->old_values['reference']);

        $this->post('/logout');
        $this->get('/nominate')->assertDontSee('Nomination received');
    }
}
