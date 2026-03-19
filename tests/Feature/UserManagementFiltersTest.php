<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementFiltersTest extends TestCase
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

    public function test_super_admin_can_filter_users_by_search_and_role(): void
    {
        $admin = $this->userWithRole(Role::SUPER_ADMIN);
        $lightBearerRole = $this->role(Role::LIGHT_BEARER);
        $initiativeAdminRole = $this->role(Role::INITIATIVE_ADMIN);

        $matchingUser = User::factory()->create([
            'name' => 'Champions Bearer',
            'email' => 'champions-bearer@example.com',
            'role_id' => $lightBearerRole->id,
        ]);

        User::factory()->create([
            'name' => 'Champions Admin',
            'email' => 'champions-admin@example.com',
            'role_id' => $initiativeAdminRole->id,
        ]);

        User::factory()->create([
            'name' => 'Other Person',
            'email' => 'other@example.com',
            'role_id' => $lightBearerRole->id,
        ]);

        $this->actingAs($admin)
            ->get('/users?search=champions&role_id='.$lightBearerRole->id)
            ->assertOk()
            ->assertViewHas('users', function ($users) use ($matchingUser) {
                return $users->total() === 1
                    && $users->getCollection()->count() === 1
                    && $users->getCollection()->first()->is($matchingUser);
            });
    }
}
