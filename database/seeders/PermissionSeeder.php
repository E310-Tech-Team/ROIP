<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define core permissions
        $permissions = [
            'initiatives.create' => 'Create Initiative',
            'initiatives.view_all' => 'View All Initiatives',
            'outreach.submit' => 'Submit Outreach Report',
            'outreach.view_own' => 'View Own Outreach History',
            'outreach.view_state' => 'View State Outreach History',
            'outreach.view_all' => 'View All Outreach History',
            'users.manage' => 'Manage Users',
        ];

        foreach ($permissions as $slug => $name) {
            Permission::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        // Assign to Roles
        $superAdmin = Role::where('name', Role::SUPER_ADMIN)->first();
        $superAdmin->permissions()->sync(Permission::all());

        $initiativeAdmin = Role::where('name', Role::INITIATIVE_ADMIN)->first();
        $initiativeAdmin->permissions()->sync(Permission::whereIn('slug', [
            'initiatives.view_all', 'outreach.submit', 'outreach.view_own'
        ])->get()); // And dynamic scope check

        $stateCoordinator = Role::where('name', Role::STATE_COORDINATOR)->first();
        $stateCoordinator->permissions()->sync(Permission::whereIn('slug', [
            'outreach.view_state', 'outreach.submit', 'initiatives.view_all'
        ])->get());

        $lightBearer = Role::where('name', Role::LIGHT_BEARER)->first();
        $lightBearer->permissions()->sync(Permission::whereIn('slug', [
            'outreach.submit', 'outreach.view_own', 'initiatives.view_all'
        ])->get());
    }
}
