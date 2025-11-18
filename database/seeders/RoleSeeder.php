<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\RoleUser;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles
        $adminRole = Role::firstOrCreate(['role_name' => 'admin']);
        $memberRole = Role::firstOrCreate(['role_name' => 'member']);

        // Create users
        $adminUser = User::firstOrCreate([
            'email' => 'admin@gmail.com'
        ], [
            'name' => 'admin',
            'password' => bcrypt('admin1234!')
        ]);

        $memberUser = User::firstOrCreate([
            'email' => 'member@gmail.com'
        ], [
            'name' => 'member',
            'password' => bcrypt('member1234!')
        ]);

        // Assign roles to users
        if (!$adminUser->role()->where('role_name', 'admin')->exists()) {
            $adminUser->role()->attach($adminRole->id);
        }

        if (!$memberUser->role()->where('role_name', 'member')->exists()) {
            $memberUser->role()->attach($memberRole->id);
        }

        echo "Roles and users seeded successfully.\n";
    }
}
