<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;

class UserService
{
    public function getOrCreateGuestUser(): User
    {
        $guestRole = Role::where('name', 'guest')->first();
        if (!$guestRole) {
            $guestRole = Role::create([
                'name' => 'guest',
                'description' => 'Guest Operator'
            ]);
        }

        return User::firstOrCreate(
            ['username' => 'guest'],
            [
                'role_id' => $guestRole->id,
                'name' => 'Guest Operator',
                'email' => 'guest@maruka.local',
                'password' => null,
            ]
        );
    }
}
