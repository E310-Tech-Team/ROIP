<?php

namespace Tests\Feature\Api;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfflineSyncApiContractTest extends TestCase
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

    private function outreachSetup(): array
    {
        $state = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Campus Alpha',
            'state_id' => $state->id,
            'type' => 'Campus',
            'address' => 'Main Gate',
        ]);
        $initiative = Initiative::create([
            'name' => 'Campus Outreach',
            'status' => 'active',
        ]);

        return [$state, $location, $initiative];
    }

    public function test_api_sync_endpoint_returns_expected_contract_and_creates_session(): void
    {
        [, $location, $initiative] = $this->outreachSetup();
        $user = $this->userWithRole(Role::LIGHT_BEARER);

        Sanctum::actingAs($user);

        $payload = [
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'attendance' => 50,
            'souls_saved' => 12,
            'rededications' => 4,
            'notes' => 'Offline sync test',
            'idempotency_key' => (string) Str::uuid(),
        ];

        $response = $this->postJson('/api/v1/outreach/sync', $payload);

        $response->assertOk()->assertJsonStructure([
            'status',
            'message',
            'session_id',
        ]);

        $this->assertDatabaseHas('outreach_sessions', [
            'id' => $response->json('session_id'),
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'user_id' => $user->id,
            'idempotency_key' => $payload['idempotency_key'],
        ]);
    }

    public function test_api_sync_endpoint_is_idempotent_for_same_key(): void
    {
        [, $location, $initiative] = $this->outreachSetup();
        $user = $this->userWithRole(Role::LIGHT_BEARER);

        Sanctum::actingAs($user);

        $payload = [
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'attendance' => 20,
            'souls_saved' => 7,
            'rededications' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ];

        $first = $this->postJson('/api/v1/outreach/sync', $payload)->assertOk();
        $second = $this->postJson('/api/v1/outreach/sync', $payload)->assertOk();

        $this->assertSame($first->json('session_id'), $second->json('session_id'));
        $this->assertSame(
            1,
            OutreachSession::where('idempotency_key', $payload['idempotency_key'])->count()
        );
    }

    public function test_web_offline_sync_endpoint_returns_expected_contract(): void
    {
        [, $location, $initiative] = $this->outreachSetup();
        $user = $this->userWithRole(Role::LIGHT_BEARER);

        $payload = [
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'attendance' => 30,
            'souls_saved' => 6,
            'rededications' => 2,
            'idempotency_key' => (string) Str::uuid(),
        ];

        $this->actingAs($user)
            ->postJson('/outreach/offline-sync', $payload)
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'session_id',
            ]);
    }

    public function test_outreach_index_contract_returns_scoped_paginated_resources(): void
    {
        [$state, $location, $initiative] = $this->outreachSetup();

        $me = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $state->id]);
        $other = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $state->id]);

        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $me->id,
            'attendance' => 10,
            'souls_saved' => 1,
            'rededications' => 0,
        ]);
        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $me->id,
            'attendance' => 20,
            'souls_saved' => 3,
            'rededications' => 1,
        ]);
        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $state->id,
            'user_id' => $other->id,
            'attendance' => 99,
            'souls_saved' => 40,
            'rededications' => 9,
        ]);

        Sanctum::actingAs($me);

        $response = $this->getJson('/api/v1/outreach');

        $response->assertOk()->assertJsonStructure([
            'data' => [[
                'id',
                'initiative',
                'location' => ['id', 'name', 'state_id'],
                'stats' => ['attendance', 'souls_saved', 'rededications'],
                'session_data',
                'notes',
                'created_at',
            ]],
        ]);

        $this->assertCount(2, $response->json('data'));
    }

    public function test_api_user_endpoint_contract_is_stable(): void
    {
        $user = $this->userWithRole(Role::LIGHT_BEARER);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'state_id',
                    'partner_id',
                    'created_at',
                ],
            ]);
    }
}
