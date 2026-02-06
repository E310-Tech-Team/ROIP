<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            StateSeeder::class,
            RoleSeeder::class,
            PermissionSeeder::class,
            RccgDirectorySeeder::class,
        ]);
        
        // Keep DatabaseSeeder "safe" for production: do not create any default users here.
        // For local/dev, register via UI or run a dedicated dev seeder/command.
    }
}
