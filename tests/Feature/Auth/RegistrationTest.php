<?php

namespace Tests\Feature\Auth;

use App\Models\RccgProvince;
use App\Models\RccgRegion;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Role::create([
            'name' => Role::LIGHT_BEARER,
            'label' => 'Light Bearer',
        ]);

        $region = RccgRegion::create(['name' => 'REGION 1']);
        $province = RccgProvince::create([
            'name' => 'LAGOS PROVINCE 1',
            'rccg_region_id' => $region->id,
        ]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone_country_code' => '234',
            'phone_national' => '8012345678',
            'phone' => '+2348012345678',
            'state_of_residence' => 'Test State',
            'address' => 'Test Address',
            'is_rccg_member' => true,
            'rccg_region_id' => $region->id,
            'rccg_province_id' => $province->id,
            'account_type' => 'individual',
            'denomination' => 'Test Denomination',
            'region' => 'Test Region',
            'parish_name' => 'Test Parish',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
