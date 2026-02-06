<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $roleName): User
    {
        $role = Role::create([
            'name' => $roleName,
            'label' => ucwords(str_replace('_', ' ', $roleName)),
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
        ]);
    }

    public function test_admin_pages_require_authentication(): void
    {
        $this->get('/analytics')->assertRedirect('/login');
        $this->get('/data-management')->assertRedirect('/login');
    }

    public function test_light_bearer_cannot_access_admin_pages(): void
    {
        $user = $this->userWithRole(Role::LIGHT_BEARER);

        $this->actingAs($user)->get('/analytics')->assertStatus(403);
        $this->actingAs($user)->get('/data-management')->assertStatus(403);
    }

    public function test_super_admin_can_access_admin_pages(): void
    {
        $user = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($user)->get('/analytics')->assertOk();
        $this->actingAs($user)->get('/data-management')->assertOk();
    }
}

