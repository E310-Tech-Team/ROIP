<?php

namespace Tests\Feature;

use App\Models\RccgProvince;
use App\Models\RccgRegion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $region = RccgRegion::create(['name' => 'REGION 1']);
        $province = RccgProvince::create([
            'name' => 'LAGOS PROVINCE 1',
            'rccg_region_id' => $region->id,
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'phone' => '555-000-0000',
                'state_of_residence' => 'Test State',
                'address' => 'Test Address',
                'is_rccg_member' => true,
                'rccg_region_id' => $region->id,
                'rccg_province_id' => $province->id,
                'account_type' => 'individual',
                'denomination' => 'Test Denomination',
                'region' => 'Test Region',
                'parish_name' => 'Test Parish',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $region = RccgRegion::create(['name' => 'REGION 1']);
        $province = RccgProvince::create([
            'name' => 'LAGOS PROVINCE 1',
            'rccg_region_id' => $region->id,
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'phone' => '555-000-0000',
                'state_of_residence' => 'Test State',
                'address' => 'Test Address',
                'is_rccg_member' => true,
                'rccg_region_id' => $region->id,
                'rccg_province_id' => $province->id,
                'account_type' => 'individual',
                'denomination' => 'Test Denomination',
                'region' => 'Test Region',
                'parish_name' => 'Test Parish',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
