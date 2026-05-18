<?php

namespace Tests\Feature;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebOutreachIdempotencyTest extends TestCase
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

    /** @return array{0:State,1:Location,2:Initiative,3:User} */
    private function outreachSetup(): array
    {
        $state = State::create(['name' => 'Lagos']);
        $location = Location::create([
            'name' => 'Campus Alpha',
            'state_id' => $state->id,
            'type' => 'Campus',
        ]);
        $initiative = Initiative::create([
            'name' => 'Campus Outreach',
            'status' => 'active',
        ]);
        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $state->id]);

        return [$state, $location, $initiative, $reporter];
    }

    public function test_double_post_with_same_idempotency_key_does_not_create_duplicate(): void
    {
        [, $location, $initiative, $reporter] = $this->outreachSetup();

        $payload = [
            'location_id' => $location->id,
            'attendance' => 30,
            'souls_saved' => 5,
            'rededications' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ];

        $this->actingAs($reporter)->post('/outreach/store/'.$initiative->id, $payload)->assertRedirect();
        $this->actingAs($reporter)->post('/outreach/store/'.$initiative->id, $payload)->assertRedirect();

        $this->assertSame(
            1,
            OutreachSession::where('idempotency_key', $payload['idempotency_key'])->count()
        );
    }

    public function test_submission_without_key_gets_one_auto_assigned(): void
    {
        [, $location, $initiative, $reporter] = $this->outreachSetup();

        $this->actingAs($reporter)->post('/outreach/store/'.$initiative->id, [
            'location_id' => $location->id,
            'attendance' => 10,
            'souls_saved' => 2,
            'rededications' => 0,
        ])->assertRedirect();

        $session = OutreachSession::where('user_id', $reporter->id)->firstOrFail();
        $this->assertNotEmpty($session->idempotency_key);
    }

    public function test_concurrent_collision_returns_existing_row_instead_of_500(): void
    {
        [, $location, $initiative, $reporter] = $this->outreachSetup();

        // Pre-seed an outreach with a fixed idempotency key — the next call
        // through the service must find this row rather than raise.
        $existingKey = (string) Str::uuid();
        $existing = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $location->state_id,
            'user_id' => $reporter->id,
            'attendance' => 100,
            'souls_saved' => 25,
            'idempotency_key' => $existingKey,
        ]);

        $service = app(\App\Services\OutreachSessionService::class);
        $session = $service->create([
            'location_id' => $location->id,
            'attendance' => 999,           // would-be different payload
            'souls_saved' => 999,
            'idempotency_key' => $existingKey,
        ], $initiative, $reporter);

        $this->assertSame($existing->id, $session->id);
        $this->assertSame(1, OutreachSession::where('idempotency_key', $existingKey)->count());
    }

    public function test_reusing_another_users_key_is_rejected(): void
    {
        [, $location, $initiative, $reporter] = $this->outreachSetup();

        $otherReporter = $this->userWithRole(Role::LIGHT_BEARER, [
            'state_id' => $location->state_id,
            'email' => 'other-lb@example.com',
        ]);

        $key = (string) Str::uuid();
        OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $location->state_id,
            'user_id' => $otherReporter->id,
            'attendance' => 1,
            'souls_saved' => 0,
            'idempotency_key' => $key,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(\App\Services\OutreachSessionService::class)->create([
            'location_id' => $location->id,
            'attendance' => 10,
            'souls_saved' => 2,
            'idempotency_key' => $key,
        ], $initiative, $reporter);
    }
}
