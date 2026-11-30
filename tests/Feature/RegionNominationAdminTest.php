<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\RccgRegion;
use App\Models\RegionNomination;
use App\Models\RegionNominee;
use App\Models\Role;
use App\Support\NominationLink;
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

        $this->assertSame(7, $log->old_values['nominee_count']);
        $this->assertStringNotContainsString('+2348099999999', json_encode($log->old_values));
        $this->assertStringNotContainsString('Pastor Submitter', json_encode($log->old_values));

        $region = RccgRegion::where('name', 'REGION 1')->firstOrFail();
        $this->get('/nominate?region=region-1&k='.NominationLink::key($region))->assertSee('Nominating for');
    }

    public function test_super_admin_sees_every_region_link_with_status(): void
    {
        $done = $this->nominationFor('REGION 1')->region;
        $open = RccgRegion::create(['name' => 'REGION 2']);
        config(['app.url' => 'https://example.test']);

        $response = $this->actingAs($this->userWithRole(Role::SUPER_ADMIN))->get('/admin/nominations');

        $response->assertOk();
        $response->assertSee('https://example.test/nominate?region=region-2&amp;k='.NominationLink::key($open), false);
        $response->assertSee('region-1', false);
        $response->assertSee('Submitted');
        $response->assertSee('Not yet');
        $response->assertSee('Download links CSV');
        $response->assertViewHas('links', fn ($links) => $links->count() === 2 && $links->firstWhere('name', 'REGION 1')['submitted'] === true);
    }

    public function test_links_csv_is_super_admin_only_and_audited(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 2']);
        config(['app.url' => 'https://example.test']);

        $this->get('/admin/nominations/links')->assertRedirect('/login');
        $this->actingAs($this->userWithRole(Role::LIGHT_BEARER))->get('/admin/nominations/links')->assertForbidden();

        $admin = $this->userWithRole(Role::SUPER_ADMIN);
        $response = $this->actingAs($admin)->get('/admin/nominations/links');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Region,Link', $csv);
        $this->assertStringContainsString('"REGION 2",https://example.test/nominate?region=region-2&k='.NominationLink::key($region), $csv);
        $this->assertSame(1, AuditLog::where('action', 'nomination_links_export')->where('user_id', $admin->id)->count());
    }

    public function test_csv_export_writes_an_audit_row_and_keeps_phones_as_text(): void
    {
        $this->nominationFor('REGION 1');
        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $csv = $this->actingAs($admin)->get('/admin/nominations/export')->streamedContent();

        $this->assertStringContainsString('"=""+2348099999999"""', $csv);
        $log = AuditLog::where('action', 'nomination_export')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(1, $log->new_values['rows']);
    }
}
