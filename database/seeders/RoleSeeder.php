<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            ['name' => 'super_admin', 'label' => 'Super Admin'],
            ['name' => 'initiative_admin', 'label' => 'Initiative Admin'],
            ['name' => 'state_coordinator', 'label' => 'State Coordinator'],
            ['name' => 'light_bearer', 'label' => 'Light Bearer'],
            ['name' => 'ngo_admin', 'label' => 'NGO/Partner Admin'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role['name']], $role);
        }
    }
}
