<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class GuestUserSeeder extends Seeder
{
    public function run(): void
    {
        $guestRole = Role::where('name', 'guest')->first();
        $adminRole = Role::where('name', 'admin')->first();
        $operatorRole = Role::where('name', 'operator')->first();

        // Create Guest User
        User::updateOrCreate(
            ['username' => 'guest'],
            [
                'role_id' => $guestRole->id,
                'name' => 'Guest Operator',
                'email' => 'guest@maruka.local',
                'password' => null,
            ]
        );

        // Create Admin User
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Admin Operator',
                'email' => 'admin@maruka.local',
                'password' => Hash::make('admin123'),
            ]
        );

        // Create Operator User
        User::updateOrCreate(
            ['username' => 'operator'],
            [
                'role_id' => $operatorRole->id,
                'name' => 'Station Operator',
                'email' => 'operator@maruka.local',
                'password' => Hash::make('operator123'),
            ]
        );
    }
}
