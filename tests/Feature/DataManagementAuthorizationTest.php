<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DataManagementAuthorizationTest extends TestCase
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

    /**
     * @return array<int, array{0:string,1:string,2:array<int,mixed>}>
     */
    public static function dataManagementRoutes(): array
    {
        return [
            ['GET',  '/data-management',                    []],
            ['GET',  '/data-management/export/all',         []],
            ['POST', '/data-management/backup/manual',      []],
            ['GET',  '/data-management/import',             []],
            ['POST', '/data-management/import/upload',      []],
            ['GET',  '/data-management/import/preview',     []],
            ['POST', '/data-management/import/execute',     []],
        ];
    }

    /**
     * @dataProvider dataManagementRoutes
     */
    public function test_state_coordinator_is_forbidden_from_data_management_routes(string $method, string $path): void
    {
        $state = State::create(['name' => 'Lagos']);
        $coordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $state->id]);

        $this->actingAs($coordinator)
            ->call($method, $path)
            ->assertForbidden();
    }

    /**
     * @dataProvider dataManagementRoutes
     */
    public function test_partner_admin_is_forbidden_from_data_management_routes(string $method, string $path): void
    {
        $partnerAdmin = $this->userWithRole(Role::PARTNER_ADMIN);

        $this->actingAs($partnerAdmin)
            ->call($method, $path)
            ->assertForbidden();
    }

    /**
     * @dataProvider dataManagementRoutes
     */
    public function test_initiative_admin_is_forbidden_from_data_management_routes(string $method, string $path): void
    {
        $initiativeAdmin = $this->userWithRole(Role::INITIATIVE_ADMIN);

        $this->actingAs($initiativeAdmin)
            ->call($method, $path)
            ->assertForbidden();
    }

    /**
     * @dataProvider dataManagementRoutes
     */
    public function test_light_bearer_is_forbidden_from_data_management_routes(string $method, string $path): void
    {
        $lightBearer = $this->userWithRole(Role::LIGHT_BEARER);

        $this->actingAs($lightBearer)
            ->call($method, $path)
            ->assertForbidden();
    }

    public function test_super_admin_can_open_data_management_index(): void
    {
        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($admin)->get('/data-management')->assertOk();
        $this->actingAs($admin)->get('/data-management/import')->assertOk();
    }

    public function test_super_admin_impersonating_lower_role_still_passes_data_management_gate(): void
    {
        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($admin)
            ->withSession(['view_as_role' => Role::STATE_COORDINATOR])
            ->get('/data-management')
            ->assertOk();
    }
}
