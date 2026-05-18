<?php

namespace Tests\Feature;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use App\Services\OutreachSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OutreachLocationNormalizationTest extends TestCase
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

    public function test_whitespace_and_case_variants_collapse_to_one_location(): void
    {
        $state = State::create(['name' => 'Lagos']);
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);
        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $state->id]);

        $service = app(OutreachSessionService::class);

        $service->create([
            'new_location_name' => '  UNILAG  Main ',
            'new_location_state_id' => $state->id,
            'new_location_type' => 'Campus',
            'new_location_address' => ' 1 University Rd ',
            'attendance' => 10,
            'souls_saved' => 2,
            'idempotency_key' => (string) Str::uuid(),
        ], $initiative, $reporter);

        $service->create([
            'new_location_name' => 'unilag main',
            'new_location_state_id' => $state->id,
            'new_location_type' => 'Campus',
            'attendance' => 12,
            'souls_saved' => 3,
            'idempotency_key' => (string) Str::uuid(),
        ], $initiative, $reporter);

        $this->assertSame(1, Location::query()
            ->where('state_id', $state->id)
            ->where('name', 'UNILAG Main')
            ->count(), 'Expected one canonicalised location row.');

        $this->assertSame(1, Location::query()->where('state_id', $state->id)->count());
    }

    public function test_empty_or_whitespace_only_name_is_rejected(): void
    {
        $state = State::create(['name' => 'Lagos']);
        $initiative = Initiative::create(['name' => 'Drive', 'status' => 'active']);
        $reporter = $this->userWithRole(Role::LIGHT_BEARER, ['state_id' => $state->id]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(OutreachSessionService::class)->create([
            'new_location_name' => '   ',
            'new_location_state_id' => $state->id,
            'new_location_type' => 'Campus',
            'attendance' => 5,
            'souls_saved' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ], $initiative, $reporter);
    }
}
