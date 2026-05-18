<?php

namespace Tests\Feature;

use App\Models\State;
use Database\Seeders\StateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StateSeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_state_seeder_twice_does_not_create_duplicates(): void
    {
        $this->seed(StateSeeder::class);
        $firstCount = State::count();

        $this->seed(StateSeeder::class);
        $this->assertSame($firstCount, State::count());

        $this->assertSame(1, State::where('name', 'Lagos')->count());
        $this->assertSame('LA', State::where('name', 'Lagos')->value('code'));
    }
}
