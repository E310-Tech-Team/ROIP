<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleEscalationTest extends TestCase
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

    public function test_state_coordinator_cannot_create_super_admin(): void
    {
        $superAdminRole = $this->role(Role::SUPER_ADMIN);
        $lightBearerRole = $this->role(Role::LIGHT_BEARER);
        $state = State::create(['name' => 'Lagos']);

        $coordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $state->id]);

        $response = $this->actingAs($coordinator)->post('/users', [
            'name' => 'Sneaky Promotion',
            'email' => 'sneaky@example.com',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
            'role_id' => $superAdminRole->id,
        ]);

        $response->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);

        // Light Bearer is still creatable
        $this->actingAs($coordinator)->post('/users', [
            'name' => 'Genuine LB',
            'email' => 'lb@example.com',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
            'role_id' => $lightBearerRole->id,
        ])->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'email' => 'lb@example.com',
            'role_id' => $lightBearerRole->id,
            'state_id' => $state->id,
        ]);
    }

    public function test_state_coordinator_cannot_promote_existing_light_bearer_to_super_admin(): void
    {
        $superAdminRole = $this->role(Role::SUPER_ADMIN);
        $lightBearerRole = $this->role(Role::LIGHT_BEARER);
        $state = State::create(['name' => 'Lagos']);

        $coordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $state->id]);

        $target = $this->userWithRole(Role::LIGHT_BEARER, [
            'state_id' => $state->id,
            'email' => 'target@example.com',
        ]);

        $this->actingAs($coordinator)
            ->put('/users/'.$target->id, [
                'name' => 'Promoted Person',
                'email' => 'target@example.com',
                'role_id' => $superAdminRole->id,
            ])
            ->assertSessionHasErrors('role_id');

        $target->refresh();
        $this->assertSame($lightBearerRole->id, $target->role_id);
    }

    public function test_state_coordinator_cannot_edit_super_admin(): void
    {
        $superAdminRole = $this->role(Role::SUPER_ADMIN);
        $state = State::create(['name' => 'Lagos']);

        $coordinator = $this->userWithRole(Role::STATE_COORDINATOR, ['state_id' => $state->id]);
        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($coordinator)
            ->put('/users/'.$admin->id, [
                'name' => 'Renamed Admin',
                'email' => $admin->email,
                'role_id' => $superAdminRole->id,
            ])
            ->assertForbidden();
    }

    public function test_super_admin_can_assign_any_role(): void
    {
        $superAdminRole = $this->role(Role::SUPER_ADMIN);
        $admin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($admin)->post('/users', [
            'name' => 'Another Admin',
            'email' => 'admin2@example.com',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
            'role_id' => $superAdminRole->id,
        ])->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'email' => 'admin2@example.com',
            'role_id' => $superAdminRole->id,
        ]);
    }
}
