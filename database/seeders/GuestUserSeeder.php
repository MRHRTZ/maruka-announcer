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
        // 1. Seed Stations
        $mriStation = \App\Models\Station::updateOrCreate(
            ['code' => 'MRI'],
            [
                'name' => 'Stasiun Manggarai',
                'license_status' => 'ACTIVE',
                'subscription_plan' => 'MONTHLY',
                'license_expired_at' => now()->addMonth(),
            ]
        );

        \App\Models\StationLocation::updateOrCreate(
            ['station_id' => $mriStation->id],
            [
                'address' => 'Jl. Manggarai Utara, Jakarta Selatan',
                'latitude' => -6.2099,
                'longitude' => 106.8497,
                'radius_meter' => 500,
            ]
        );

        $gmrStation = \App\Models\Station::updateOrCreate(
            ['code' => 'GMR'],
            [
                'name' => 'Stasiun Gambir',
                'license_status' => 'ACTIVE',
                'subscription_plan' => 'YEARLY',
                'license_expired_at' => now()->addYear(),
            ]
        );

        \App\Models\StationLocation::updateOrCreate(
            ['station_id' => $gmrStation->id],
            [
                'address' => 'Jl. Medan Merdeka Timur, Jakarta Pusat',
                'latitude' => -6.1768,
                'longitude' => 106.8306,
                'radius_meter' => 500,
            ]
        );

        // Get Role IDs
        $ownerRole = Role::where('name', 'OWNER')->first();
        $adminRole = Role::where('name', 'ADMIN')->first();
        $userRole = Role::where('name', 'USER')->first();
        $guestRole = Role::where('name', 'GUEST_OFFICER')->first();

        // 2. Seed Users
        // OWNER
        User::updateOrCreate(
            ['username' => 'MRHRTZ'],
            [
                'role_id' => $ownerRole->id,
                'station_id' => null,
                'name' => 'Owner Platform',
                'email' => 'owner@maruka.local',
                'password' => Hash::make('redrex123'),
            ]
        );

        // MRI Users
        User::updateOrCreate(
            ['username' => 'admin_mri'],
            [
                'role_id' => $adminRole->id,
                'station_id' => $mriStation->id,
                'name' => 'Admin Manggarai',
                'email' => 'admin_mri@maruka.local',
                'password' => Hash::make('admin123'),
            ]
        );

        User::updateOrCreate(
            ['username' => 'user_mri'],
            [
                'role_id' => $userRole->id,
                'station_id' => $mriStation->id,
                'name' => 'Operator Manggarai',
                'email' => 'user_mri@maruka.local',
                'password' => Hash::make('user123'),
            ]
        );

        User::updateOrCreate(
            ['username' => 'guest_mri'],
            [
                'role_id' => $guestRole->id,
                'station_id' => $mriStation->id,
                'name' => 'Guest Manggarai',
                'email' => 'guest_mri@maruka.local',
                'password' => null,
            ]
        );

        // GMR Users
        User::updateOrCreate(
            ['username' => 'admin_gmr'],
            [
                'role_id' => $adminRole->id,
                'station_id' => $gmrStation->id,
                'name' => 'Admin Gambir',
                'email' => 'admin_gmr@maruka.local',
                'password' => Hash::make('admin123'),
            ]
        );

        User::updateOrCreate(
            ['username' => 'user_gmr'],
            [
                'role_id' => $userRole->id,
                'station_id' => $gmrStation->id,
                'name' => 'Operator Gambir',
                'email' => 'user_gmr@maruka.local',
                'password' => Hash::make('user123'),
            ]
        );

        User::updateOrCreate(
            ['username' => 'guest_gmr'],
            [
                'role_id' => $guestRole->id,
                'station_id' => $gmrStation->id,
                'name' => 'Guest Gambir',
                'email' => 'guest_gmr@maruka.local',
                'password' => null,
            ]
        );
    }
}
