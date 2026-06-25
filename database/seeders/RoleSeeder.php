<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'description' => 'System Administrator with full access to settings, user management, and logs.'
            ],
            [
                'name' => 'operator',
                'description' => 'Station Operator with access to announcer buttons, music queue, and soundboard.'
            ],
            [
                'name' => 'guest',
                'description' => 'Guest Operator with default access. Reverts to standard operation.'
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
